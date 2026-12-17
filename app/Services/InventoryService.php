<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Lock;
use App\Helpers\IdGenerator;
use App\Repositories\ProductRepository;
use App\Repositories\StockMovementRepository;
use App\Repositories\UserRepository;

class InventoryService
{
    public const PER_PAGE = 25;

    public const REASONS = [
        'initial'  => 'Stok awal',
        'opname'   => 'Hasil hitung ulang (stok opname)',
        'damaged'  => 'Barang rusak / kedaluwarsa',
        'lost'     => 'Barang hilang',
        'correct'  => 'Koreksi salah catat',
        'other'    => 'Lainnya (isi catatan)',
    ];

    public function __construct(
        private ProductRepository $products,
        private StockMovementRepository $movements,
        private UserRepository $users,
        private AuditLogger $audit
    ) {
    }

    /** @return array{types:int,available:int,low:int,out:int} hanya produk aktif */
    public function summary(): array
    {
        $s = ['types' => 0, 'available' => 0, 'low' => 0, 'out' => 0];
        foreach ($this->products->all() as $p) {
            if (!UserRepository::isActive($p)) {
                continue;
            }
            $s['types']++;
            $s[ProductService::stockStatus($p)]++;
        }
        return $s;
    }

    /**
     * Mengatur stok ke angka hasil hitung. Selisihnya dicatat sebagai
     * pergerakan ADJUSTMENT di Stock_Movements.
     *
     * Urutan tulis: catatan pergerakan dulu, baru stok produk. Jika langkah kedua
     * gagal, ada catatan tanpa perubahan stok; itu terlihat jelas di riwayat
     * (stock_after tidak sama dengan stok produk) dan bisa dikoreksi ulang.
     *
     * @return array{before:int|float,after:int|float,delta:int|float}
     * @throws ValidationException
     */
    public function adjust(string $productId, string $newStockRaw, string $reasonKey, string $note, string $userId): array
    {
        return Lock::run(function () use ($productId, $newStockRaw, $reasonKey, $note, $userId) {
            $p = $this->products->find($productId);
            if ($p === null) {
                throw new ValidationException(['_' => 'Produk tidak ditemukan.']);
            }

            $e = [];
            $allowDecimal = strtoupper($p['allow_decimal_quantity']) === 'TRUE';
            $after = ProductService::parseQuantity($newStockRaw, $allowDecimal);
            if (trim($newStockRaw) === '' || $after === null) {
                $e['new_stock'] = $allowDecimal
                    ? 'Stok harus angka 0 atau lebih (maks. 3 desimal).'
                    : 'Stok harus bilangan bulat 0 atau lebih untuk produk ini.';
            }

            $note = trim($note);
            if (!isset(self::REASONS[$reasonKey])) {
                $e['reason'] = 'Pilih alasan penyesuaian.';
            } elseif ($reasonKey === 'other' && mb_strlen($note) < 3) {
                $e['note'] = 'Catatan wajib diisi jika alasan "Lainnya".';
            }
            if (mb_strlen($note) > 200) {
                $e['note'] = 'Catatan maksimal 200 karakter.';
            }
            if ($e) {
                throw new ValidationException($e);
            }

            $before = (float) $p['stock'];
            $afterF = round((float) $after, 3);
            $delta = round($afterF - $before, 3);
            if ($delta == 0.0) {
                throw new ValidationException(['new_stock' => 'Stok sama dengan stok saat ini. Tidak ada yang diubah.']);
            }

            $norm = fn (float $n) => fmod($n, 1.0) === 0.0 ? (int) $n : $n;
            $reasonText = self::REASONS[$reasonKey] . ($note !== '' ? ': ' . $note : '');
            $now = date('Y-m-d H:i:s');
            $movementId = IdGenerator::make('MOV');

            $this->movements->append([
                'movement_id'    => $movementId,
                'product_id'     => $p['product_id'],
                'user_id'        => $userId,
                'movement_type'  => 'ADJUSTMENT',
                'quantity'       => $norm($delta),
                'stock_before'   => $norm($before),
                'stock_after'    => $norm($afterF),
                'reference_type' => 'manual',
                'reference_id'   => $movementId,
                'notes'          => $reasonText,
                'created_at'     => $now,
            ]);

            $this->products->update((int) $p['_row'], [
                'stock'      => $norm($afterF),
                'updated_at' => $now,
            ]);

            $this->audit->log(
                $userId,
                'inventory.adjust',
                'product',
                $p['product_id'],
                ['stock' => $norm($before)],
                ['stock' => $norm($afterF)],
                $reasonText
            );

            return ['before' => $norm($before), 'after' => $norm($afterF), 'delta' => $norm($delta)];
        });
    }

    /**
     * Riwayat pergerakan stok, terbaru di atas.
     * @param array{product_id?:string,type?:string,page?:int} $f
     * @return array{items:array,total:int,page:int,pages:int}
     */
    public function movements(array $f): array
    {
        $names = [];
        $units = [];
        foreach ($this->products->all() as $p) {
            $names[$p['product_id']] = $p['product_name'];
            $units[$p['product_id']] = $p['unit'];
        }
        $users = [];
        foreach ($this->users->all() as $u) {
            $users[$u['user_id']] = $u['full_name'];
        }

        $items = [];
        foreach ($this->movements->all() as $m) {
            if (($f['product_id'] ?? '') !== '' && $m['product_id'] !== $f['product_id']) {
                continue;
            }
            if (($f['type'] ?? '') !== '' && $m['movement_type'] !== $f['type']) {
                continue;
            }
            $m['product_name'] = $names[$m['product_id']] ?? '(produk dihapus)';
            $m['unit'] = $units[$m['product_id']] ?? '';
            $m['user_name'] = $users[$m['user_id']] ?? $m['user_id'];
            $items[] = $m;
        }

        usort($items, fn ($a, $b) => [$b['created_at'], $b['_row']] <=> [$a['created_at'], $a['_row']]);

        $total = count($items);
        $pages = max(1, (int) ceil($total / self::PER_PAGE));
        $page = min(max(1, (int) ($f['page'] ?? 1)), $pages);

        return [
            'items' => array_slice($items, ($page - 1) * self::PER_PAGE, self::PER_PAGE),
            'total' => $total,
            'page'  => $page,
            'pages' => $pages,
        ];
    }
}
