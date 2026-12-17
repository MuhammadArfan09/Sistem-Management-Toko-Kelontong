<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Lock;
use App\Helpers\Format;
use App\Repositories\ProductRepository;
use App\Repositories\PurchaseRepository;
use App\Repositories\StockMovementRepository;
use App\Repositories\SupplierRepository;
use App\Repositories\UserRepository;
use RuntimeException;

class PurchaseService
{
    public const PER_PAGE = 20;
    private const MAX_LINES = 100;

    public function __construct(
        private ProductRepository $products,
        private PurchaseRepository $purchases,
        private SupplierRepository $suppliers,
        private StockMovementRepository $movements,
        private UserRepository $users,
        private AuditLogger $audit
    ) {
    }

    /** Produk aktif untuk pilihan di form pembelian (memuat modal; hanya owner). */
    public function productOptions(): array
    {
        $out = [];
        foreach ($this->products->all() as $p) {
            if (!UserRepository::isActive($p)) {
                continue;
            }
            $out[] = [
                'id'      => $p['product_id'],
                'name'    => $p['product_name'],
                'sku'     => $p['sku'],
                'unit'    => $p['unit'],
                'decimal' => strtoupper($p['allow_decimal_quantity']) === 'TRUE',
                'stock'   => (float) $p['stock'],
                'last'    => (int) round((float) $p['last_purchase_price']),
            ];
        }
        usort($out, fn ($a, $b) => strcmp(mb_strtolower($a['name']), mb_strtolower($b['name'])));
        return $out;
    }

    /**
     * Rumus modal rata-rata tertimbang. Stok lama nol (atau kurang) memakai harga beli baru.
     */
    public static function weightedAverage(float $oldStock, float $oldAvg, float $qty, float $price): float
    {
        if ($oldStock <= 0) {
            return round($price, 2);
        }
        return round(($oldStock * $oldAvg + $qty * $price) / ($oldStock + $qty), 2);
    }

    /**
     * Mencatat pembelian (dianggap lunas saat dicatat). Pada setiap baris:
     * stok bertambah, harga beli terakhir diperbarui, modal rata-rata dihitung ulang,
     * dan pergerakan stok IN dicatat.
     *
     * Aman dari ganda: purchase_id diturunkan dari idempotency_key. Urutan tulis
     * (satu kunci flock): Purchase_Items, Products, Stock_Movements, lalu Purchases
     * sebagai penanda selesai. Jika putus di tengah, pengiriman ulang ditolak dengan
     * pesan jelas, bukan diproses ganda.
     *
     * @param array{supplier_id?:mixed,purchase_date?:mixed,notes?:mixed,idempotency_key?:mixed,items?:mixed} $in
     * @return array{purchase_id:string,purchase_number:string,total:int,duplicate:bool}
     * @throws ValidationException
     */
    public function create(array $in, string $userId): array
    {
        $key = (string) ($in['idempotency_key'] ?? '');
        if (!preg_match('/^[A-Za-z0-9-]{16,64}$/', $key)) {
            throw new ValidationException(['_' => 'Kunci formulir tidak valid. Muat ulang halaman.']);
        }
        return Lock::run(fn () => $this->doCreate($in, $userId, $key), 20);
    }

    private function doCreate(array $in, string $userId, string $key): array
    {
        $suffix = strtoupper(substr(hash('sha256', $key), 0, 12));
        $purchaseId = 'PUR-' . $suffix;

        $existing = $this->purchases->find($purchaseId);
        if ($existing !== null) {
            return [
                'purchase_id'     => $purchaseId,
                'purchase_number' => $existing['purchase_number'],
                'total'           => (int) round((float) $existing['total_amount']),
                'duplicate'       => true,
            ];
        }
        if ($this->purchases->items($purchaseId) !== []) {
            throw new RuntimeException(
                'Pembelian sebelumnya tersimpan sebagian karena gangguan. Jangan ulangi; periksa Riwayat Stok dan Pembelian, lalu koreksi lewat Inventaris.'
            );
        }

        $e = [];

        $supplier = $this->suppliers->find(trim((string) ($in['supplier_id'] ?? '')));
        if ($supplier === null) {
            $e['supplier_id'] = 'Pilih pemasok.';
        }

        $date = trim((string) ($in['purchase_date'] ?? ''));
        $ts = preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) ? strtotime($date) : false;
        if ($ts === false || date('Y-m-d', $ts) !== $date || $date < '2000-01-01') {
            $e['purchase_date'] = 'Tanggal pembelian tidak valid.';
        } elseif ($date > date('Y-m-d')) {
            $e['purchase_date'] = 'Tanggal pembelian tidak boleh di masa depan.';
        }

        $notes = trim((string) ($in['notes'] ?? ''));
        if (mb_strlen($notes) > 200) {
            $e['notes'] = 'Catatan maksimal 200 karakter.';
        }

        $rawItems = $in['items'] ?? null;
        if (!is_array($rawItems) || $rawItems === []) {
            $e['_'] = 'Tambahkan minimal satu produk.';
        } elseif (count($rawItems) > self::MAX_LINES) {
            $e['_'] = 'Maksimal ' . self::MAX_LINES . ' baris produk per pembelian.';
        }

        // Katalog produk, lalu proses baris berurutan dengan keadaan berjalan per produk
        $catalog = [];
        foreach ($this->products->all() as $p) {
            $catalog[$p['product_id']] = $p;
        }
        $running = []; // product_id => [stock, avg, row]
        $lines = [];

        foreach (is_array($rawItems) ? array_values($rawItems) : [] as $i => $row) {
            $pid = is_array($row) ? trim((string) ($row['product_id'] ?? '')) : '';
            $p = $catalog[$pid] ?? null;
            if ($p === null) {
                $e["item:$i"] = 'Baris ' . ($i + 1) . ': pilih produk dari daftar.';
                continue;
            }
            if (!UserRepository::isActive($p)) {
                $e["item:$i"] = "Baris " . ($i + 1) . ": {$p['product_name']} nonaktif.";
                continue;
            }
            $allowDecimal = strtoupper($p['allow_decimal_quantity']) === 'TRUE';
            $qty = ProductService::parseQuantity((string) ($row['quantity'] ?? ''), $allowDecimal);
            if ($qty === null || $qty <= 0 || $qty > 999999) {
                $e["item:$i"] = 'Baris ' . ($i + 1) . ': jumlah ' . ($allowDecimal
                    ? 'harus lebih dari 0 (maks. 3 desimal).' : 'harus bilangan bulat lebih dari 0.');
                continue;
            }
            $price = ProductService::parseMoney((string) ($row['price'] ?? ''));
            if ($price === null || $price <= 0) {
                $e["item:$i"] = 'Baris ' . ($i + 1) . ': harga beli harus angka bulat Rupiah lebih dari 0.';
                continue;
            }

            $running[$pid] ??= ['stock' => (float) $p['stock'], 'avg' => (float) $p['average_cost'], 'row' => (int) $p['_row']];
            $st = &$running[$pid];

            $milli = (int) round($qty * 1000);
            $subtotal = intdiv($milli * $price + 500, 1000);
            $before = $st['stock'];
            $newAvg = self::weightedAverage($st['stock'], $st['avg'], $milli / 1000, (float) $price);
            $st['stock'] = round($st['stock'] + $milli / 1000, 3);
            $st['avg'] = $newAvg;
            $st['last'] = $price;
            unset($st);

            $lines[] = [
                'p' => $p, 'milli' => $milli, 'price' => $price, 'subtotal' => $subtotal,
                'before' => $before, 'after' => $running[$pid]['stock'],
            ];
        }

        if ($e) {
            throw new ValidationException($e);
        }

        $total = array_sum(array_column($lines, 'subtotal'));
        if ($total <= 0) {
            throw new ValidationException(['_' => 'Total pembelian harus lebih dari Rp0.']);
        }

        $now = date('Y-m-d H:i:s');
        $number = $this->nextNumber();
        $norm = fn (float $n) => fmod($n, 1.0) === 0.0 ? (int) $n : $n;

        $itemRows = [];
        $moveRows = [];
        foreach ($lines as $n => $l) {
            $p = $l['p'];
            $qty = $norm($l['milli'] / 1000);
            $itemRows[] = [
                'purchase_item_id'      => "PIT-$suffix-" . ($n + 1),
                'purchase_id'           => $purchaseId,
                'product_id'            => $p['product_id'],
                'product_name_snapshot' => $p['product_name'],
                'unit_snapshot'         => $p['unit'],
                'quantity'              => $qty,
                'purchase_price'        => $l['price'],
                'subtotal'              => $l['subtotal'],
            ];
            $moveRows[] = [
                'movement_id'    => "MOV-$suffix-" . ($n + 1),
                'product_id'     => $p['product_id'],
                'user_id'        => $userId,
                'movement_type'  => 'IN',
                'quantity'       => $qty,
                'stock_before'   => $norm($l['before']),
                'stock_after'    => $norm($l['after']),
                'reference_type' => 'purchase',
                'reference_id'   => $purchaseId,
                'notes'          => $number,
                'created_at'     => $now,
            ];
        }

        // Keadaan akhir tiap produk (satu pembaruan per produk)
        $updates = [];
        foreach ($running as $pid => $st) {
            $updates[$st['row']] = [
                'stock'               => $norm($st['stock']),
                'average_cost'        => $st['avg'],
                'last_purchase_price' => $st['last'],
                'updated_at'          => $now,
            ];
        }

        $this->purchases->appendItems($itemRows);
        $this->products->updateMany($updates);
        $this->movements->appendMany($moveRows);
        $this->purchases->append([
            'purchase_id'     => $purchaseId,
            'purchase_number' => $number,
            'supplier_id'     => $supplier['supplier_id'],
            'user_id'         => $userId,
            'total_amount'    => $total,
            'status'          => 'completed',
            'purchase_date'   => $date,
            'notes'           => $notes,
            'idempotency_key' => $key,
        ]);

        $this->audit->log($userId, 'purchase.create', 'purchase', $purchaseId, null, [
            'purchase_number' => $number, 'supplier' => $supplier['supplier_name'], 'total' => $total, 'lines' => count($lines),
        ]);

        return ['purchase_id' => $purchaseId, 'purchase_number' => $number, 'total' => $total, 'duplicate' => false];
    }

    /** PBL-20261130-0001 (urutan harian berdasarkan tanggal pencatatan). */
    private function nextNumber(): string
    {
        $head = 'PBL-' . date('Ymd') . '-';
        $max = 0;
        foreach ($this->purchases->all() as $p) {
            if (str_starts_with($p['purchase_number'], $head)) {
                $max = max($max, (int) substr($p['purchase_number'], strlen($head)));
            }
        }
        return $head . str_pad((string) ($max + 1), 4, '0', STR_PAD_LEFT);
    }

    /** @return array<string,mixed>|null */
    public function detail(string $purchaseId): ?array
    {
        $p = $this->purchases->find($purchaseId);
        if ($p === null) {
            return null;
        }
        $supplier = $this->suppliers->find($p['supplier_id']);
        $names = [];
        foreach ($this->users->all() as $u) {
            $names[$u['user_id']] = $u['full_name'];
        }
        return [
            'purchase'      => $p,
            'items'         => $this->purchases->items($purchaseId),
            'supplier_name' => $supplier['supplier_name'] ?? '(pemasok tidak ditemukan)',
            'user_name'     => $names[$p['user_id']] ?? $p['user_id'],
        ];
    }

    /**
     * @param array{from?:string,to?:string,supplier_id?:string,page?:int} $f
     * @return array{items:array,total:int,page:int,pages:int,summary:array{count:int,amount:int}}
     */
    public function history(array $f): array
    {
        $from = $f['from'] ?? date('Y-m-01');
        $to = $f['to'] ?? date('Y-m-d');
        $sid = $f['supplier_id'] ?? '';

        $supplierNames = [];
        foreach ($this->suppliers->all() as $s) {
            $supplierNames[$s['supplier_id']] = $s['supplier_name'];
        }

        $items = [];
        $count = 0;
        $amount = 0;
        foreach ($this->purchases->all() as $p) {
            if ($p['purchase_date'] < $from || $p['purchase_date'] > $to) {
                continue;
            }
            if ($sid !== '' && $p['supplier_id'] !== $sid) {
                continue;
            }
            if ($p['status'] === 'completed') {
                $count++;
                $amount += (int) round((float) $p['total_amount']);
            }
            $p['supplier_name'] = $supplierNames[$p['supplier_id']] ?? '(tidak ditemukan)';
            $items[] = $p;
        }
        usort($items, fn ($a, $b) => [$b['purchase_date'], $b['_row']] <=> [$a['purchase_date'], $a['_row']]);

        $total = count($items);
        $pages = max(1, (int) ceil($total / self::PER_PAGE));
        $page = min(max(1, (int) ($f['page'] ?? 1)), $pages);

        return [
            'items'   => array_slice($items, ($page - 1) * self::PER_PAGE, self::PER_PAGE),
            'total'   => $total,
            'page'    => $page,
            'pages'   => $pages,
            'summary' => ['count' => $count, 'amount' => $amount],
        ];
    }
}
