<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Lock;
use App\Helpers\Format;
use App\Repositories\CustomerRepository;
use App\Repositories\ProductRepository;
use App\Repositories\ReceivableRepository;
use App\Repositories\SalesRepository;
use App\Repositories\SettingsRepository;
use App\Repositories\StockMovementRepository;
use App\Repositories\UserRepository;
use RuntimeException;

class SalesService
{
    public const PER_PAGE = 20;
    private const MAX_LINES = 100;
    private const METHODS = ['cash', 'transfer', 'qris'];

    public function __construct(
        private ProductRepository $products,
        private SalesRepository $sales,
        private StockMovementRepository $movements,
        private SettingsRepository $settings,
        private UserRepository $users,
        private AuditLogger $audit,
        private CustomerRepository $customers,
        private ReceivableRepository $receivables
    ) {
    }

    // ------------------------------------------------------------------
    // Kasir
    // ------------------------------------------------------------------

    /** Produk aktif untuk layar kasir. Tidak memuat modal. */
    public function posProducts(): array
    {
        $out = [];
        foreach ($this->products->all() as $p) {
            if (!UserRepository::isActive($p)) {
                continue;
            }
            $out[] = [
                'id'      => $p['product_id'],
                'sku'     => $p['sku'],
                'barcode' => $p['barcode'],
                'name'    => $p['product_name'],
                'unit'    => $p['unit'],
                'price'   => (int) round((float) $p['selling_price']),
                'stock'   => (float) $p['stock'],
                'decimal' => strtoupper($p['allow_decimal_quantity']) === 'TRUE',
                'cat'     => $p['category_id'],
            ];
        }
        usort($out, fn ($a, $b) => strcmp(mb_strtolower($a['name']), mb_strtolower($b['name'])));
        return $out;
    }

    /**
     * Menyimpan penjualan. Semua harga, total, dan stok dihitung ulang di sini;
     * angka dari browser hanya dipakai sebagai niat (produk, jumlah, diskon, uang diterima).
     *
     * Aman dari transaksi ganda: ID transaksi diturunkan dari idempotency_key, sehingga
     * pengiriman ulang dengan kunci yang sama mengembalikan transaksi yang sudah ada.
     *
     * Urutan tulis (satu kunci flock untuk semuanya):
     *   1) Sale_Items  2) Sale_Payments (bon: hanya jika ada uang muka)  3) stok Products
     *   4) Stock_Movements  5) Receivables (hanya bon)  6) Sales (penanda selesai)
     * Baris Sales ditulis TERAKHIR. Jika proses putus di tengah, transaksi tidak tampil
     * sebagai selesai, dan pengiriman ulang ditolak dengan pesan jelas (bukan diproses ganda).
     * Pemeriksa: php scripts/check_sales_integrity.php
     *
     * @param array{items?:array,discount_amount?:mixed,payment_method?:mixed,amount_received?:mixed,idempotency_key?:mixed} $in
     * @param array{user_id:string,role:string} $user
     * @return array{sale_id:string,invoice_number:string,total:int,change:int,duplicate:bool,credit:bool,outstanding:int}
     * @throws ValidationException
     */
    public function checkout(array $in, array $user): array
    {
        $key = (string) ($in['idempotency_key'] ?? '');
        if (!preg_match('/^[A-Za-z0-9-]{16,64}$/', $key)) {
            throw new ValidationException(['_' => 'Kunci transaksi tidak valid. Muat ulang halaman kasir.']);
        }
        return Lock::run(fn () => $this->doCheckout($in, $user, $key), 20);
    }

    private function doCheckout(array $in, array $user, string $key): array
    {
        $suffix = strtoupper(substr(hash('sha256', $key), 0, 12));
        $saleId = 'SAL-' . $suffix;

        // --- Pengiriman ulang? -------------------------------------------------
        $existing = $this->sales->findSale($saleId);
        if ($existing !== null) {
            $pay = $this->paymentInfo($this->sales->payments($saleId));
            return [
                'sale_id'        => $saleId,
                'invoice_number' => $existing['invoice_number'],
                'total'          => (int) $existing['total_amount'],
                'change'         => $pay['change'],
                'duplicate'      => true,
                'credit'         => $existing['customer_id'] !== '' && $this->receivables->findBySale($saleId) !== null,
                'outstanding'    => max(0, (int) $existing['total_amount'] - $pay['paid']),
            ];
        }
        if ($this->sales->items($saleId) !== [] || $this->sales->payments($saleId) !== []
            || $this->receivables->findBySale($saleId) !== null) {
            throw new RuntimeException(
                'Transaksi sebelumnya tersimpan sebagian karena gangguan. Jangan ulangi; hubungi pemilik untuk memeriksa (scripts/check_sales_integrity.php).'
            );
        }

        // --- Validasi masukan --------------------------------------------------
        $errors = [];
        $rawItems = $in['items'] ?? null;
        if (!is_array($rawItems) || $rawItems === []) {
            throw new ValidationException(['_' => 'Keranjang kosong.']);
        }
        if (count($rawItems) > self::MAX_LINES) {
            throw new ValidationException(['_' => 'Maksimal ' . self::MAX_LINES . ' baris produk per transaksi.']);
        }

        $catalog = [];
        foreach ($this->products->all() as $p) {
            $catalog[$p['product_id']] = $p;
        }

        // Gabungkan baris produk yang sama (dalam satuan seperseribu agar bebas float)
        $milli = [];
        foreach ($rawItems as $i => $row) {
            $pid = is_array($row) ? (string) ($row['product_id'] ?? '') : '';
            $p = $catalog[$pid] ?? null;
            if ($p === null) {
                $errors["item:$i"] = 'Ada produk yang tidak dikenal. Muat ulang halaman kasir.';
                continue;
            }
            if (!UserRepository::isActive($p)) {
                $errors["item:$pid"] = "{$p['product_name']} sudah dinonaktifkan dan tidak bisa dijual.";
                continue;
            }
            $allowDecimal = strtoupper($p['allow_decimal_quantity']) === 'TRUE';
            $qty = ProductService::parseQuantity((string) ($row['quantity'] ?? ''), $allowDecimal);
            if ($qty === null || $qty <= 0 || $qty > 999999) {
                $errors["item:$pid"] = $allowDecimal
                    ? "Jumlah {$p['product_name']} harus lebih dari 0 (maks. 3 desimal)."
                    : "Jumlah {$p['product_name']} harus bilangan bulat lebih dari 0.";
                continue;
            }
            $milli[$pid] = ($milli[$pid] ?? 0) + (int) round($qty * 1000);
        }

        // Stok cukup?
        foreach ($milli as $pid => $q) {
            $p = $catalog[$pid];
            $stockMilli = (int) round((float) $p['stock'] * 1000);
            if ($q > $stockMilli) {
                $errors["item:$pid"] = "Stok {$p['product_name']} tidak cukup (tersisa "
                    . Format::quantity($p['stock']) . " {$p['unit']}).";
            }
        }
        if ($errors) {
            throw new ValidationException($errors);
        }

        // --- Hitung ulang total (bilangan bulat Rupiah) -------------------------
        $subtotal = 0;
        $lines = [];
        foreach ($milli as $pid => $q) {
            $p = $catalog[$pid];
            $price = (int) round((float) $p['selling_price']);
            $lineTotal = intdiv($q * $price + 500, 1000); // pembulatan ke Rupiah terdekat
            $subtotal += $lineTotal;
            $lines[] = ['p' => $p, 'milli' => $q, 'price' => $price, 'subtotal' => $lineTotal];
        }

        $discount = 0;
        $rawDiscount = trim((string) ($in['discount_amount'] ?? ''));
        if ($rawDiscount !== '' && $rawDiscount !== '0') {
            if ($user['role'] !== 'owner') {
                $errors['discount_amount'] = 'Kasir tidak memiliki izin memberi diskon.';
            } else {
                $d = ProductService::parseMoney($rawDiscount);
                if ($d === null) {
                    $errors['discount_amount'] = 'Diskon harus berupa angka bulat Rupiah.';
                } elseif ($d > $subtotal) {
                    $errors['discount_amount'] = 'Diskon tidak boleh melebihi subtotal.';
                } else {
                    $discount = $d;
                }
            }
        }
        $total = $subtotal - $discount;
        if (!isset($errors['discount_amount']) && $total <= 0) {
            $errors['discount_amount'] = 'Total transaksi harus lebih dari Rp0.';
        }

        // --- Pembayaran ----------------------------------------------------------
        $credit = in_array($in['credit'] ?? false, [true, 1, '1', 'true'], true);
        $method = (string) ($in['payment_method'] ?? '');
        $received = 0;
        $change = 0;
        $customerId = '';
        $dueDate = '';
        $down = 0;

        if ($credit) {
            $customerId = (string) ($in['customer_id'] ?? '');
            if ($customerId === '' || $this->customers->find($customerId) === null) {
                $errors['customer_id'] = 'Pilih pelanggan untuk transaksi bon.';
            }
            $rawDue = trim((string) ($in['due_date'] ?? ''));
            if ($rawDue !== '') {
                $ts = preg_match('/^\d{4}-\d{2}-\d{2}$/', $rawDue) ? strtotime($rawDue) : false;
                if ($ts === false || date('Y-m-d', $ts) !== $rawDue) {
                    $errors['due_date'] = 'Tanggal jatuh tempo tidak valid.';
                } elseif ($rawDue < date('Y-m-d') || $rawDue > date('Y-m-d', strtotime('+365 days'))) {
                    $errors['due_date'] = 'Jatuh tempo harus antara hari ini dan 1 tahun ke depan.';
                } else {
                    $dueDate = $rawDue;
                }
            }
            $rawDown = trim((string) ($in['down_payment'] ?? ''));
            if ($rawDown !== '' && $rawDown !== '0') {
                $d = ProductService::parseMoney($rawDown);
                if ($d === null || $d <= 0) {
                    $errors['down_payment'] = 'Uang muka harus angka bulat Rupiah.';
                } elseif ($d >= $total) {
                    $errors['down_payment'] = 'Uang muka harus lebih kecil dari total. Jika lunas, jangan pilih bon.';
                } elseif (!in_array($method, self::METHODS, true)) {
                    $errors['payment_method'] = 'Pilih metode pembayaran uang muka.';
                } else {
                    $down = $d;
                }
            }
            $received = $down;
            if ($down === 0) {
                $method = '';
            }
        } elseif (!in_array($method, self::METHODS, true)) {
            $errors['payment_method'] = 'Pilih metode pembayaran.';
        } elseif ($method === 'cash') {
            $r = ProductService::parseMoney((string) ($in['amount_received'] ?? ''));
            if ($r === null || $r < $total) {
                $errors['amount_received'] = 'Uang diterima kurang dari total (' . Format::rupiah($total) . ').';
            } else {
                $received = $r;
                $change = $r - $total;
            }
        } else {
            $received = $total; // transfer / QRIS dibayar tepat sebesar total
        }
        if ($errors) {
            throw new ValidationException($errors);
        }

        // --- Siapkan seluruh baris --------------------------------------------------
        $now = date('Y-m-d H:i:s');
        $invoice = $this->nextInvoiceNumber();
        $norm = fn (float $n) => fmod($n, 1.0) === 0.0 ? (int) $n : $n;

        $itemRows = [];
        $stockUpdates = [];
        $movementRows = [];
        foreach ($lines as $n => $l) {
            $p = $l['p'];
            $qty = $norm($l['milli'] / 1000);
            $itemRows[] = [
                'sale_item_id'          => "SIT-$suffix-" . ($n + 1),
                'sale_id'               => $saleId,
                'product_id'            => $p['product_id'],
                'product_name_snapshot' => $p['product_name'],
                'unit_snapshot'         => $p['unit'],
                'quantity'              => $qty,
                'selling_price'         => $l['price'],
                'cost_price'            => $norm((float) $p['average_cost']),
                'subtotal'              => $l['subtotal'],
            ];

            $before = (float) $p['stock'];
            $after = round($before - $l['milli'] / 1000, 3);
            $stockUpdates[(int) $p['_row']] = ['stock' => $norm($after), 'updated_at' => $now];
            $movementRows[] = [
                'movement_id'    => "MOV-$suffix-" . ($n + 1),
                'product_id'     => $p['product_id'],
                'user_id'        => $user['user_id'],
                'movement_type'  => 'OUT',
                'quantity'       => -$qty,
                'stock_before'   => $norm($before),
                'stock_after'    => $norm($after),
                'reference_type' => 'sale',
                'reference_id'   => $saleId,
                'notes'          => $invoice,
                'created_at'     => $now,
            ];
        }

        $paidNow = $credit ? $down : $total;
        $paymentRow = [
            'payment_id'       => "PAY-$suffix",
            'sale_id'          => $saleId,
            'user_id'          => $user['user_id'],
            'amount'           => $paidNow,
            'payment_method'   => $method,
            'payment_type'     => 'payment',
            'reference_number' => '',
            'notes'            => "received=$received;change=$change",
            'idempotency_key'  => $key,
            'paid_at'          => $now,
        ];

        $saleRow = [
            'sale_id'         => $saleId,
            'invoice_number'  => $invoice,
            'cashier_id'      => $user['user_id'],
            'customer_id'     => $customerId,
            'subtotal'        => $subtotal,
            'discount_amount' => $discount,
            'total_amount'    => $total,
            'status'          => 'completed',
            'idempotency_key' => $key,
            'created_at'      => $now,
            'completed_at'    => $now,
            'cancelled_at'    => '',
            'cancel_reason'   => '',
        ];

        // --- Tulis ----------------------------------------------------------------
        $this->sales->appendItems($itemRows);
        if ($paidNow > 0) {
            $this->sales->appendPayment($paymentRow);
        }
        $this->products->updateMany($stockUpdates);
        $this->movements->appendMany($movementRows);
        if ($credit) {
            $this->receivables->append([
                'receivable_id' => "RCV-$suffix",
                'sale_id'       => $saleId,
                'due_date'      => $dueDate,
                'status'        => $down > 0 ? 'partial' : 'unpaid',
                'notes'         => '',
                'created_at'    => $now,
                'updated_at'    => $now,
            ]);
        }
        $this->sales->appendSale($saleRow);

        return [
            'sale_id'        => $saleId,
            'invoice_number' => $invoice,
            'total'          => $total,
            'change'         => $change,
            'duplicate'      => false,
            'credit'         => $credit,
            'outstanding'    => $total - $paidNow,
        ];
    }

    /** INV-20261129-0001: awalan dari Settings, urutan harian. */
    private function nextInvoiceNumber(): string
    {
        $prefix = preg_replace('/[^A-Za-z0-9]/', '', $this->settings->all()['invoice_prefix'] ?? 'INV') ?: 'INV';
        $head = $prefix . '-' . date('Ymd') . '-';

        $max = 0;
        foreach ($this->sales->allSales() as $s) {
            if (str_starts_with($s['invoice_number'], $head)) {
                $max = max($max, (int) substr($s['invoice_number'], strlen($head)));
            }
        }
        return $head . str_pad((string) ($max + 1), 4, '0', STR_PAD_LEFT);
    }

    /**
     * Cek apakah transaksi dengan kunci ini sudah tersimpan. Menunggu kunci tulis
     * agar permintaan yang masih berjalan selesai dulu, sehingga jawabannya pasti.
     * @return array{found:bool,sale_id?:string}
     */
    public function statusByKey(string $key, array $user): array
    {
        if (!preg_match('/^[A-Za-z0-9-]{16,64}$/', $key)) {
            return ['found' => false];
        }
        return Lock::run(function () use ($key, $user) {
            $saleId = 'SAL-' . strtoupper(substr(hash('sha256', $key), 0, 12));
            $sale = $this->sales->findSale($saleId);
            if ($sale === null || ($user['role'] !== 'owner' && $sale['cashier_id'] !== $user['user_id'])) {
                return ['found' => false];
            }
            return ['found' => true, 'sale_id' => $saleId];
        }, 20);
    }

    // ------------------------------------------------------------------
    // Nota dan riwayat
    // ------------------------------------------------------------------

    /**
     * Data nota. Kasir hanya boleh melihat transaksinya sendiri.
     * @return array<string,mixed>|null
     */
    public function receipt(string $saleId, array $user): ?array
    {
        $sale = $this->sales->findSale($saleId);
        if ($sale === null) {
            return null;
        }
        if ($user['role'] !== 'owner' && $sale['cashier_id'] !== $user['user_id']) {
            throw new ValidationException(['_' => 'Anda hanya dapat melihat transaksi Anda sendiri.']);
        }

        $names = [];
        foreach ($this->users->all() as $u) {
            $names[$u['user_id']] = $u['full_name'];
        }
        $payments = $this->sales->payments($saleId);
        $pay = $this->paymentInfo($payments);

        $customer = $sale['customer_id'] !== '' ? $this->customers->find($sale['customer_id']) : null;
        $rcv = $this->receivables->findBySale($saleId);
        $ledger = $rcv !== null ? ReceivableService::ledger($sale, $payments, $rcv) : null;
        $payList = [];
        foreach ($payments as $p) {
            $payList[] = [
                'type'   => $p['payment_type'],
                'amount' => (int) round((float) $p['amount']),
                'method' => $p['payment_method'],
                'at'     => $p['paid_at'],
            ];
        }

        return [
            'sale'         => $sale,
            'items'        => $this->sales->items($saleId),
            'customer'     => $customer,
            'receivable'   => $rcv,
            'ledger'       => $ledger,
            'payments'     => $payList,
            'payment'      => $pay,
            'cashier_name' => $names[$sale['cashier_id']] ?? $sale['cashier_id'],
            'shop'         => $this->settings->all(),
        ];
    }

    /**
     * @param array{from?:string,to?:string,q?:string,page?:int} $f tanggal Y-m-d
     * @return array{items:array,total:int,page:int,pages:int,summary:array{count:int,revenue:int}}
     */
    public function history(array $f, array $user): array
    {
        $from = $f['from'] ?? date('Y-m-d');
        $to = $f['to'] ?? date('Y-m-d');
        $q = mb_strtolower(trim($f['q'] ?? ''));

        $names = [];
        foreach ($this->users->all() as $u) {
            $names[$u['user_id']] = $u['full_name'];
        }
        $methods = [];
        $payBySale = [];
        foreach ($this->sales->payments() as $p) {
            $methods[$p['sale_id']] = $p['payment_method'];
            $payBySale[$p['sale_id']][] = $p;
        }
        $rcvBySale = [];
        foreach ($this->receivables->all() as $r) {
            $rcvBySale[$r['sale_id']] = $r;
        }
        $custNames = [];
        foreach ($this->customers->all() as $c) {
            $custNames[$c['customer_id']] = $c['customer_name'];
        }

        $items = [];
        $count = 0;
        $revenue = 0;
        foreach ($this->sales->allSales() as $s) {
            if ($user['role'] !== 'owner' && $s['cashier_id'] !== $user['user_id']) {
                continue;
            }
            $day = substr($s['created_at'], 0, 10);
            if ($day < $from || $day > $to) {
                continue;
            }
            if ($q !== '' && !str_contains(mb_strtolower($s['invoice_number']), $q)) {
                continue;
            }
            if ($s['status'] === 'completed') {
                $count++;
                $revenue += (int) round((float) $s['total_amount']);
            }
            $s['cashier_name'] = $names[$s['cashier_id']] ?? $s['cashier_id'];
            $s['method'] = $methods[$s['sale_id']] ?? '';
            $s['customer_name'] = $custNames[$s['customer_id']] ?? '';
            $s['credit_outstanding'] = null;
            if (isset($rcvBySale[$s['sale_id']])) {
                $s['credit_outstanding'] = ReceivableService::ledger($s, $payBySale[$s['sale_id']] ?? [], $rcvBySale[$s['sale_id']])['outstanding'];
            }
            $items[] = $s;
        }

        usort($items, fn ($a, $b) => [$b['created_at'], $b['_row']] <=> [$a['created_at'], $a['_row']]);

        $total = count($items);
        $pages = max(1, (int) ceil($total / self::PER_PAGE));
        $page = min(max(1, (int) ($f['page'] ?? 1)), $pages);

        return [
            'items'   => array_slice($items, ($page - 1) * self::PER_PAGE, self::PER_PAGE),
            'total'   => $total,
            'page'    => $page,
            'pages'   => $pages,
            'summary' => ['count' => $count, 'revenue' => $revenue],
        ];
    }

    /** @return array{method:string,received:int,change:int,paid:int} */
    private function paymentInfo(array $payments): array
    {
        $info = ['method' => '', 'received' => 0, 'change' => 0, 'paid' => 0];
        foreach ($payments as $p) {
            if ($p['payment_type'] !== 'payment') {
                continue;
            }
            $info['method'] = $p['payment_method'];
            $info['paid'] += (int) round((float) $p['amount']);
            if (preg_match('/received=(\d+);change=(\d+)/', $p['notes'], $m)) {
                $info['received'] += (int) $m[1];
                $info['change'] += (int) $m[2];
            }
        }
        return $info;
    }
}
