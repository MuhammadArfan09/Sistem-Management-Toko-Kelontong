<?php

declare(strict_types=1);

namespace App\Services;

use App\Helpers\IdGenerator;
use App\Repositories\CategoryRepository;
use App\Repositories\ProductRepository;
use App\Repositories\UserRepository;

class CategoryService
{
    public function __construct(
        private CategoryRepository $categories,
        private ProductRepository $products,
        private AuditLogger $audit
    ) {
    }

    /**
     * Semua kategori (urut nama) + jumlah produk aktif di tiap kategori.
     * @return array<int,array<string,mixed>>
     */
    public function all(): array
    {
        $counts = [];
        foreach ($this->products->all() as $p) {
            if (UserRepository::isActive($p)) {
                $counts[$p['category_id']] = ($counts[$p['category_id']] ?? 0) + 1;
            }
        }

        $list = $this->categories->all();
        foreach ($list as &$c) {
            $c['product_count'] = $counts[$c['category_id']] ?? 0;
            $c['active'] = UserRepository::isActive($c);
        }
        unset($c);

        usort($list, fn ($a, $b) => strcmp(mb_strtolower($a['category_name']), mb_strtolower($b['category_name'])));
        return $list;
    }

    public function find(string $id): ?array
    {
        return $this->categories->find($id);
    }

    /** Membuat (id kosong) atau mengubah kategori. @return string category_id */
    public function save(?string $id, string $name, string $description, string $userId): string
    {
        $name = trim(preg_replace('/\s+/u', ' ', $name));
        $description = trim($description);
        $errors = [];

        if ($name === '' || mb_strlen($name) < 2 || mb_strlen($name) > 60) {
            $errors['category_name'] = 'Nama kategori 2-60 karakter.';
        }
        if (mb_strlen($description) > 200) {
            $errors['description'] = 'Deskripsi maksimal 200 karakter.';
        }

        $existing = null;
        if ($id !== null && $id !== '') {
            $existing = $this->categories->find($id);
            if ($existing === null) {
                throw new ValidationException(['_' => 'Kategori tidak ditemukan.']);
            }
        }

        if (!isset($errors['category_name'])) {
            foreach ($this->categories->all() as $c) {
                $same = mb_strtolower($c['category_name']) === mb_strtolower($name);
                if ($same && $c['category_id'] !== ($existing['category_id'] ?? null)) {
                    $errors['category_name'] = 'Nama kategori sudah dipakai.';
                    break;
                }
            }
        }
        if ($errors) {
            throw new ValidationException($errors);
        }

        $now = date('Y-m-d H:i:s');

        if ($existing === null) {
            $newId = IdGenerator::make('CAT');
            $this->categories->create([
                'category_id'   => $newId,
                'category_name' => $name,
                'description'   => $description,
                'is_active'     => 'TRUE',
                'created_at'    => $now,
                'updated_at'    => $now,
            ]);
            $this->audit->log($userId, 'category.create', 'category', $newId, null, ['category_name' => $name]);
            return $newId;
        }

        if ($existing['category_name'] !== $name || $existing['description'] !== $description) {
            $this->categories->update((int) $existing['_row'], [
                'category_name' => $name,
                'description'   => $description,
                'updated_at'    => $now,
            ]);
            $this->audit->log(
                $userId,
                'category.update',
                'category',
                $existing['category_id'],
                ['category_name' => $existing['category_name'], 'description' => $existing['description']],
                ['category_name' => $name, 'description' => $description]
            );
        }
        return $existing['category_id'];
    }

    public function setActive(string $id, bool $active, string $userId): void
    {
        $cat = $this->categories->find($id);
        if ($cat === null) {
            throw new ValidationException(['_' => 'Kategori tidak ditemukan.']);
        }
        if (UserRepository::isActive($cat) === $active) {
            return;
        }

        if (!$active) {
            $used = 0;
            foreach ($this->products->all() as $p) {
                if ($p['category_id'] === $id && UserRepository::isActive($p)) {
                    $used++;
                }
            }
            if ($used > 0) {
                throw new ValidationException([
                    '_' => "Kategori masih dipakai {$used} produk aktif. Pindahkan atau nonaktifkan produknya dulu.",
                ]);
            }
        }

        $this->categories->update((int) $cat['_row'], [
            'is_active'  => $active ? 'TRUE' : 'FALSE',
            'updated_at' => date('Y-m-d H:i:s'),
        ]);
        $this->audit->log(
            $userId,
            $active ? 'category.activate' : 'category.deactivate',
            'category',
            $id,
            ['category_name' => $cat['category_name']]
        );
    }
}
