<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Lock;
use App\Core\Permissions;
use App\Helpers\Format;
use App\Repositories\CustomerRepository;
use App\Repositories\ReceivableRepository;
use App\Repositories\SalesRepository;
use App\Repositories\UserRepository;

/**
 * Piutang (bon). Sisa utang TIDAK disimpan; selalu dihitung dari
 * Sales.total_amount dikurangi pembayaran bersih (Sale_Payments: payment - refund).
 * Kolom Receivables.status hanya disinkronkan agar mudah dibaca di Google Sheets.
 */
class ReceivableService
{
    private const METHODS = ['cash', 'transfer', 'qris'];

    public function __construct(
        private ReceivableRepository $receivables,
        private SalesRepository $sales,
        private CustomerRepository $customers,
        private UserRepository $users,
        private AuditLogger $audit
    ) {
    }

    /**
     * Perhitungan murni satu piutang.
     * @param array $payments baris Sale_Payments milik sale ini
     * @return array{total:int,paid:int,outstanding:int,status:string,due_date:string,overdue:bool,days_overdue:int}
     */
    public static function ledger(array $sale, array $payments, ?array $rcv, ?string $today = null): array
    {
        $today ??= date('Y-m-d');
        $total = (int) round((float) $sale['total_amount']);
        $paid = 0;
        foreach ($payments as $p) {
            $amt = (int) round((float) $p['amount']);
            $paid += $p['payment_type'] === 'refund' ? -$amt : $amt;
        }
        $paid = max(0, $paid);
        $cancelled = ($sale['status'] ?? '') === 'cancelled';
        $outstanding = $cancelled ? 0 : max(0, $total - $paid);

        if ($cancelled) {
            $status = 'cancelled';
        } elseif ($outstanding === 0) {
            $status = 'paid';
        } elseif ($paid > 0) {
            $status = 'partial';
        } else {
            $status = 'unpaid';
        }

        $due = (string) ($rcv['due_date'] ?? '');
        $overdue = $outstanding > 0 && $due !== '' && $due < $today;
        $days = $overdue ? (int) floor((strtotime($today) - strtotime($due)) / 86400) : 0;

        return [
            'total' => $total, 'paid' => $paid, 'outstanding' => $outstanding,
            'status' => $status, 'due_date' => $due, 'overdue' => $overdue, 'days_overdue' => $days,
        ];
    }

    /** Semua piutang beserta hitungan terkini. @return array<int,array<string,mixed>> */
    private function rows(): array
    {
        $sales = [];
        foreach ($this->sales->allSales() as $s) {
            $sales[$s['sale_id']] = $s;
        }
        $payBySale = [];
        foreach ($this->sales->payments() as $p) {
            $payBySale[$p['sale_id']][] = $p;
        }
        $cust = [];
        foreach ($this->customers->all() as $c) {
            $cust[$c['customer_id']] = $c;
        }

        $out = [];
        foreach ($this->receivables->all() as $r) {
            $s = $sales[$r['sale_id']] ?? null;
            if ($s === null) {
                continue; // baris piutang tanpa transaksi selesai: diabaikan (lihat check_sales_integrity.php)
            }
            $l = self::ledger($s, $payBySale[$s['sale_id']] ?? [], $r);
            $c = $cust[$s['customer_id']] ?? null;
            $out[] = $l + [
                'receivable_id' => $r['receivable_id'],
                'sale_id'       => $s['sale_id'],
                'invoice'       => $s['invoice_number'],
                'customer_id'   => $s['customer_id'],
                'customer_name' => $c['customer_name'] ?? '(pelanggan tidak ditemukan)',
                'phone'         => $c['phone'] ?? '',
                'sale_date'     => substr($s['created_at'], 0, 10),
                'cashier_id'    => $s['cashier_id'],
                'stored_status' => $r['status'],
                '_row'          => (int) $r['_row'],
            ];
        }
        return $out;
    }

    /**
     * @param array{status?:string,q?:string} $f status: open|unpaid|partial|paid|overdue|all
     * @return array{items:array,summary:array{outstanding:int,open:int,overdue:int,overdue_amount:int,customers:int}}
     */
    public function listing(array $f): array
    {
        $all = $this->rows();

        $sum = ['outstanding' => 0, 'open' => 0, 'overdue' => 0, 'overdue_amount' => 0, 'customers' => 0];
        $who = [];
        foreach ($all as $r) {
            if ($r['outstanding'] > 0) {
                $sum['outstanding'] += $r['outstanding'];
                $sum['open']++;
                $who[$r['customer_id']] = true;
                if ($r['overdue']) {
                    $sum['overdue']++;
                    $sum['overdue_amount'] += $r['outstanding'];
                }
            }
        }
        $sum['customers'] = count($who);

        $status = $f['status'] ?? 'open';
        $q = mb_strtolower(trim($f['q'] ?? ''));
        $items = array_values(array_filter($all, function ($r) use ($status, $q) {
            $ok = match ($status) {
                'unpaid', 'partial', 'paid' => $r['status'] === $status,
                'overdue' => $r['overdue'],
                'all'     => true,
                default   => $r['outstanding'] > 0,
            };
            if (!$ok) {
                return false;
            }
            return $q === '' || str_contains(mb_strtolower($r['customer_name'] . ' ' . $r['invoice'] . ' ' . $r['phone']), $q);
        }));

        usort($items, fn ($a, $b) => [$a['overdue'] ? 0 : 1, $a['due_date'] ?: '9999-99-99', $a['sale_date'], $a['_row']]
            <=> [$b['overdue'] ? 0 : 1, $b['due_date'] ?: '9999-99-99', $b['sale_date'], $b['_row']]);

        return ['items' => $items, 'summary' => $sum];
    }

    /** Piutang milik satu pelanggan (semua status), terbaru dulu. */
    public function forCustomer(string $customerId): array
    {
        $list = array_values(array_filter($this->rows(), fn ($r) => $r['customer_id'] === $customerId));
        usort($list, fn ($a, $b) => [$b['sale_date'], $b['_row']] <=> [$a['sale_date'], $a['_row']]);
        return $list;
    }

    /** Total sisa piutang per pelanggan. @return array<string,int> */
    public function outstandingByCustomer(): array
    {
        $m = [];
        foreach ($this->rows() as $r) {
            if ($r['outstanding'] > 0) {
                $m[$r['customer_id']] = ($m[$r['customer_id']] ?? 0) + $r['outstanding'];
            }
        }
        return $m;
    }

    /** @return array<string,mixed>|null */
    public function detail(string $receivableId): ?array
    {
        $r = $this->receivables->find($receivableId);
        if ($r === null) {
            return null;
        }
        $sale = $this->sales->findSale($r['sale_id']);
        if ($sale === null) {
            return null;
        }
        $payments = $this->sales->payments($sale['sale_id']);
        $names = [];
        foreach ($this->users->all() as $u) {
            $names[$u['user_id']] = $u['full_name'];
        }
        $history = [];
        foreach ($payments as $p) {
            $history[] = [
                'payment_id' => $p['payment_id'],
                'type'       => $p['payment_type'],
                'amount'     => (int) round((float) $p['amount']),
                'method'     => $p['payment_method'],
                'by'         => $names[$p['user_id']] ?? $p['user_id'],
                'at'         => $p['paid_at'],
                'note'       => preg_match('/note=(.*)$/', $p['notes'], $m) ? $m[1] : '',
            ];
        }
        usort($history, fn ($a, $b) => strcmp($a['at'], $b['at']));

        return [
            'receivable'  => $r,
            'sale'        => $sale,
            'customer'    => $this->customers->find($sale['customer_id']),
            'items'       => $this->sales->items($sale['sale_id']),
            'ledger'      => self::ledger($sale, $payments, $r),
            'history'     => $history,
            'cashier_name' => $names[$sale['cashier_id']] ?? $sale['cashier_id'],
        ];
    }

    /**
     * Mencatat pembayaran bon. Idempotent: kunci yang sama tidak mencatat dua kali.
     * @param array{user_id:string,role:string} $user
     * @return array{payment_id:string,outstanding:int,status:string,duplicate:bool}
     * @throws ValidationException
     */
    public function pay(string $receivableId, mixed $amountRaw, string $method, string $note, string $key, array $user): array
    {
        if (!Permissions::canManageReceivables($user)) {
            throw new ValidationException(['_' => 'Anda tidak memiliki izin mencatat pembayaran bon.']);
        }
        if (!preg_match('/^[A-Za-z0-9-]{16,64}$/', $key)) {
            throw new ValidationException(['_' => 'Kunci pembayaran tidak valid. Muat ulang halaman.']);
        }

        return Lock::run(function () use ($receivableId, $amountRaw, $method, $note, $key, $user) {
            $r = $this->receivables->find($receivableId);
            $sale = $r ? $this->sales->findSale($r['sale_id']) : null;
            if ($r === null || $sale === null) {
                throw new ValidationException(['_' => 'Piutang tidak ditemukan.']);
            }

            $payments = $this->sales->payments($sale['sale_id']);
            $paymentId = 'PAY-' . strtoupper(substr(hash('sha256', $key), 0, 12));

            // Pengiriman ulang?
            foreach ($this->sales->payments() as $p) {
                if ($p['payment_id'] === $paymentId) {
                    if ($p['sale_id'] !== $sale['sale_id']) {
                        throw new ValidationException(['_' => 'Kunci pembayaran sudah dipakai. Muat ulang halaman.']);
                    }
                    $l = self::ledger($sale, $payments, $r);
                    return ['payment_id' => $paymentId, 'outstanding' => $l['outstanding'], 'status' => $l['status'], 'duplicate' => true];
                }
            }

            $l = self::ledger($sale, $payments, $r);
            $e = [];
            if ($l['status'] === 'cancelled') {
                throw new ValidationException(['_' => 'Transaksi ini sudah dibatalkan.']);
            }
            if ($l['outstanding'] <= 0) {
                throw new ValidationException(['_' => 'Piutang ini sudah lunas.']);
            }
            $amount = ProductService::parseMoney((string) $amountRaw);
            if ($amount === null || $amount <= 0) {
                $e['amount'] = 'Jumlah bayar harus angka bulat Rupiah lebih dari 0.';
            } elseif ($amount > $l['outstanding']) {
                $e['amount'] = 'Jumlah bayar melebihi sisa piutang (' . Format::rupiah($l['outstanding']) . ').';
            }
            if (!in_array($method, self::METHODS, true)) {
                $e['method'] = 'Pilih metode pembayaran.';
            }
            $note = trim(str_replace([';', "\n", "\r"], ' ', $note));
            if (mb_strlen($note) > 100) {
                $e['notes'] = 'Catatan maksimal 100 karakter.';
            }
            if ($e) {
                throw new ValidationException($e);
            }

            $now = date('Y-m-d H:i:s');
            $this->sales->appendPayment([
                'payment_id'       => $paymentId,
                'sale_id'          => $sale['sale_id'],
                'user_id'          => $user['user_id'],
                'amount'           => $amount,
                'payment_method'   => $method,
                'payment_type'     => 'payment',
                'reference_number' => $receivableId,
                'notes'            => "received=$amount;change=0" . ($note !== '' ? ";note=$note" : ''),
                'idempotency_key'  => $key,
                'paid_at'          => $now,
            ]);

            $after = $l['outstanding'] - $amount;
            $status = $after === 0 ? 'paid' : 'partial';
            if ($r['status'] !== $status) {
                $this->receivables->update((int) $r['_row'], ['status' => $status, 'updated_at' => $now]);
            }
            $this->audit->log($user['user_id'], 'receivable.payment', 'receivable', $receivableId,
                ['outstanding' => $l['outstanding']], ['paid' => $amount, 'outstanding' => $after, 'method' => $method]);

            return ['payment_id' => $paymentId, 'outstanding' => $after, 'status' => $status, 'duplicate' => false];
        }, 20);
    }
}
