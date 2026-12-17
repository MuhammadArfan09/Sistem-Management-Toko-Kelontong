<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Lock;
use App\Helpers\IdGenerator;
use App\Repositories\CategoryRepository;
use App\Repositories\ProductRepository;
use App\Repositories\UserRepository;

class ProductService
{
    public const PER_PAGE = 20;

    public function __construct(
        private ProductRepository $products,
        private CategoryRepository $categories,
        private AuditLogger $audit
    ) {
    }

    /** available | low | out */
    public static function stockStatus(array $p): string
    {
        $stock = (float) ($p['stock'] ?? 0);
        $min = (float) ($p['minimum_stock'] ?? 0);
        if ($stock <= 0) {
            return 'out';
        }
        return $stock <= $min ? 'low' : 'available';
    }

    /**
     * @param array{q?:string,category_id?:string,status?:string,stock?:string,page?:int} $f
     * @param bool $includeCost false untuk kasir: kolom modal dibuang dari hasil
     * @return array{items:array,total:int,page:int,pages:int}
     */
    public function listProducts(array $f, bool $includeCost): array
    {
        $cats = [];
        foreach ($this->categories->all() as $c) {
            $cats[$c['category_id']] = $c['category_name'];
        }

        $q = mb_strtolower(trim($f['q'] ?? ''));
        $catId = $f['category_id'] ?? '';
        $status = $f['status'] ?? 'active';
        $stockFilter = $f['stock'] ?? '';

        $items = [];
        foreach ($this->products->all() as $p) {
            $active = UserRepository::isActive($p);
            if ($status === 'active' && !$active) {
                continue;
            }
            if ($status === 'inactive' && $active) {
                continue;
            }
            if ($catId !== '' && $p['category_id'] !== $catId) {
                continue;
            }
            $st = self::stockStatus($p);
            if ($stockFilter === 'low' && $st !== 'low') {
                continue;
            }
            if ($stockFilter === 'out' && $st !== 'out') {
                continue;
            }
            if ($q !== '') {
                $hay = mb_strtolower($p['product_name'] . ' ' . $p['sku'] . ' ' . $p['barcode']);
                if (!str_contains($hay, $q)) {
                    continue;
                }
            }

            $p['active'] = $active;
            $p['stock_status'] = $st;
            $p['category_name'] = $cats[$p['category_id']] ?? '(tanpa kategori)';
            if (!$includeCost) {
                unset($p['average_cost'], $p['last_purchase_price']);
            }
            $items[] = $p;
        }

        usort($items, fn ($a, $b) => strcmp(mb_strtolower($a['product_name']), mb_strtolower($b['product_name'])));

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

    public function find(string $id): ?array
    {
        return $this->products->find($id);
    }

    /** Daftar kategori untuk dropdown. $onlyActive=true untuk form produk. */
    public function categoryOptions(bool $onlyActive): array
    {
        $list = array_filter(
            $this->categories->all(),
            fn ($c) => !$onlyActive || UserRepository::isActive($c)
        );
        usort($list, fn ($a, $b) => strcmp(mb_strtolower($a['category_name']), mb_strtolower($b['category_name'])));
        return array_values($list);
    }

    /**
     * Membuat (id kosong) atau mengubah produk. Stok TIDAK diubah di sini;
     * stok hanya berubah lewat pembelian, penjualan, atau penyesuaian stok.
     * @param array<string,mixed> $in isian mentah dari form
     * @return string product_id
     * @throws ValidationException
     */
    public function save(?string $id, array $in, string $userId): string
    {
        return Lock::run(fn () => $this->doSave($id, $in, $userId));
    }

    private function doSave(?string $id, array $in, string $userId): string
    {
        $existing = null;
        if ($id !== null && $id !== '') {
            $existing = $this->products->find($id);
            if ($existing === null) {
                throw new ValidationException(['_' => 'Produk tidak ditemukan.']);
            }
        }

        $e = [];

        $name = trim(preg_replace('/\s+/u', ' ', (string) ($in['product_name'] ?? '')));
        if (mb_strlen($name) < 2 || mb_strlen($name) > 100) {
            $e['product_name'] = 'Nama produk 2-100 karakter.';
        }

        $sku = strtoupper(trim((string) ($in['sku'] ?? '')));
        if (!preg_match('~^[A-Z0-9._/-]{1,30}$~', $sku)) {
            $e['sku'] = 'SKU wajib diisi: huruf, angka, titik, strip, atau garis miring (maks. 30).';
        }

        $barcode = trim((string) ($in['barcode'] ?? ''));
        if ($barcode !== '' && !preg_match('/^[0-9A-Za-z-]{4,30}$/', $barcode)) {
            $e['barcode'] = 'Barcode 4-30 karakter (huruf, angka, strip) atau kosongkan.';
        }

        $unit = trim((string) ($in['unit'] ?? ''));
        if ($unit === '' || mb_strlen($unit) > 15) {
            $e['unit'] = 'Satuan wajib diisi (maks. 15 karakter).';
        }

        $categoryId = trim((string) ($in['category_id'] ?? ''));
        $cat = $categoryId !== '' ? $this->categories->find($categoryId) : null;
        $categoryChanged = $existing === null || $existing['category_id'] !== $categoryId;
        if ($cat === null) {
            $e['category_id'] = 'Pilih kategori.';
        } elseif ($categoryChanged && !UserRepository::isActive($cat)) {
            $e['category_id'] = 'Kategori tidak aktif.';
        }

        $allowDecimal = !empty($in['allow_decimal_quantity']);

        $cost = self::parseMoney((string) ($in['average_cost'] ?? ''));
        if ($cost === null) {
            $e['average_cost'] = 'Modal harus berupa angka bulat Rupiah, 0 atau lebih.';
        }
        $price = self::parseMoney((string) ($in['selling_price'] ?? ''));
        if ($price === null) {
            $e['selling_price'] = 'Harga jual harus berupa angka bulat Rupiah, 0 atau lebih.';
        }

        $min = self::parseQuantity((string) ($in['minimum_stock'] ?? '0'), $allowDecimal);
        if ($min === null) {
            $e['minimum_stock'] = $allowDecimal
                ? 'Stok minimum harus angka 0 atau lebih (maks. 3 desimal).'
                : 'Stok minimum harus bilangan bulat 0 atau lebih.';
        }

        if ($existing !== null && !$allowDecimal && fmod((float) $existing['stock'], 1.0) !== 0.0) {
            $e['allow_decimal_quantity'] = 'Stok saat ini berisi pecahan. Sesuaikan stok dulu sebelum mematikan kuantitas desimal.';
        }

        // Keunikan SKU dan barcode (tidak membedakan huruf besar/kecil)
        if (!isset($e['sku']) || !isset($e['barcode'])) {
            foreach ($this->products->all() as $p) {
                if ($existing !== null && $p['product_id'] === $existing['product_id']) {
                    continue;
                }
                if (!isset($e['sku']) && strtoupper(trim($p['sku'])) === $sku) {
                    $e['sku'] = 'SKU sudah dipakai produk lain.';
                }
                if (!isset($e['barcode']) && $barcode !== '' && strtolower(trim($p['barcode'])) === strtolower($barcode)) {
                    $e['barcode'] = 'Barcode sudah dipakai produk lain.';
                }
            }
        }

        if ($e) {
            throw new ValidationException($e);
        }

        $now = date('Y-m-d H:i:s');
        $fields = [
            'category_id'            => $categoryId,
            'sku'                    => $sku,
            'barcode'                => $barcode,
            'product_name'           => $name,
            'unit'                   => $unit,
            'average_cost'           => $cost,
            'selling_price'          => $price,
            'minimum_stock'          => $min,
            'allow_decimal_quantity' => $allowDecimal ? 'TRUE' : 'FALSE',
        ];

        if ($existing === null) {
            $newId = IdGenerator::make('PRD');
            $this->products->create($fields + [
                'product_id'          => $newId,
                'last_purchase_price' => $cost,
                'stock'               => 0,
                'is_active'           => 'TRUE',
                'created_at'          => $now,
                'updated_at'          => $now,
            ]);
            $this->audit->log($userId, 'product.create', 'product', $newId, null, $fields);
            return $newId;
        }

        $old = [];
        $new = [];
        foreach ($fields as $k => $v) {
            if (!self::sameValue($existing[$k] ?? '', $v)) {
                $old[$k] = $existing[$k] ?? '';
                $new[$k] = $v;
            }
        }

        if ($new !== []) {
            $this->products->update((int) $existing['_row'], $new + ['updated_at' => $now]);
            $priceChanged = isset($new['average_cost']) || isset($new['selling_price']);
            $this->audit->log(
                $userId,
                $priceChanged ? 'product.price_change' : 'product.update',
                'product',
                $existing['product_id'],
                $old,
                $new
            );
        }
        return $existing['product_id'];
    }

    public function setActive(string $id, bool $active, string $userId): void
    {
        Lock::run(function () use ($id, $active, $userId) {
            $p = $this->products->find($id);
            if ($p === null) {
                throw new ValidationException(['_' => 'Produk tidak ditemukan.']);
            }
            if (UserRepository::isActive($p) === $active) {
                return;
            }
            if ($active) {
                $cat = $this->categories->find($p['category_id']);
                if ($cat === null || !UserRepository::isActive($cat)) {
                    throw new ValidationException(['_' => 'Kategori produk ini tidak aktif. Ubah kategorinya atau aktifkan kategorinya dulu.']);
                }
            }
            $this->products->update((int) $p['_row'], [
                'is_active'  => $active ? 'TRUE' : 'FALSE',
                'updated_at' => date('Y-m-d H:i:s'),
            ]);
            $this->audit->log(
                $userId,
                $active ? 'product.activate' : 'product.deactivate',
                'product',
                $id,
                ['product_name' => $p['product_name'], 'stock' => $p['stock']]
            );
        });
    }

    /** "15.000", "Rp 15000", "15000" => 15000. Pecahan atau negatif => null. */
    public static function parseMoney(string $raw): ?int
    {
        $s = preg_replace('/^\s*Rp\.?\s*/i', '', trim($raw));
        $s = str_replace(['.', ' '], '', (string) $s);
        if (!preg_match('/^\d{1,12}$/', $s)) {
            return null;
        }
        return (int) $s;
    }

    /** "2,5" atau "2.5" => 2.5. Bilangan bulat saja jika $allowDecimal=false. */
    public static function parseQuantity(string $raw, bool $allowDecimal): int|float|null
    {
        $s = str_replace(',', '.', trim($raw));
        if ($s === '') {
            $s = '0';
        }
        if (!preg_match('/^\d{1,9}(\.\d{1,3})?$/', $s)) {
            return null;
        }
        if (str_contains($s, '.')) {
            if (!$allowDecimal) {
                return null;
            }
            $f = (float) $s;
            return fmod($f, 1.0) === 0.0 ? (int) $f : $f;
        }
        return (int) $s;
    }

    private static function sameValue(mixed $a, mixed $b): bool
    {
        if (is_numeric($a) && is_numeric($b)) {
            return abs((float) $a - (float) $b) < 0.0000001;
        }
        return (string) $a === (string) $b;
    }
}
