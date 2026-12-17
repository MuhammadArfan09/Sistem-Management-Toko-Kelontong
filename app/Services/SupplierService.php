<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Lock;
use App\Helpers\IdGenerator;
use App\Repositories\SupplierRepository;

class SupplierService
{
    public function __construct(private SupplierRepository $suppliers, private AuditLogger $audit)
    {
    }

    /** @return array<int,array<string,string>> urut nama */
    public function all(): array
    {
        $list = $this->suppliers->all();
        usort($list, fn ($a, $b) => strcmp(mb_strtolower($a['supplier_name']), mb_strtolower($b['supplier_name'])));
        return $list;
    }

    public function find(string $id): ?array
    {
        return $this->suppliers->find($id);
    }

    /**
     * Membuat (id kosong) atau mengubah pemasok.
     * Pemasok tidak dihapus: sheet Suppliers tidak punya status aktif, dan
     * riwayat pembelian merujuk ke ID-nya.
     * @param array{supplier_name?:string,phone?:string,address?:string,notes?:string} $in
     * @throws ValidationException
     */
    public function save(?string $id, array $in, string $userId): string
    {
        return Lock::run(function () use ($id, $in, $userId) {
            $name = trim(preg_replace('/\s+/u', ' ', (string) ($in['supplier_name'] ?? '')));
            $phone = trim((string) ($in['phone'] ?? ''));
            $address = trim((string) ($in['address'] ?? ''));
            $notes = trim((string) ($in['notes'] ?? ''));
            $e = [];

            if (mb_strlen($name) < 2 || mb_strlen($name) > 100) {
                $e['supplier_name'] = 'Nama pemasok 2-100 karakter.';
            }
            if ($phone !== '' && !preg_match('/^[0-9+() -]{6,20}$/', $phone)) {
                $e['phone'] = 'Nomor telepon 6-20 karakter (angka, +, strip, spasi).';
            }
            if (mb_strlen($address) > 200) {
                $e['address'] = 'Alamat maksimal 200 karakter.';
            }
            if (mb_strlen($notes) > 200) {
                $e['notes'] = 'Catatan maksimal 200 karakter.';
            }

            $existing = null;
            if ($id !== null && $id !== '') {
                $existing = $this->suppliers->find($id);
                if ($existing === null) {
                    throw new ValidationException(['_' => 'Pemasok tidak ditemukan.']);
                }
            }

            if (!isset($e['supplier_name'])) {
                foreach ($this->suppliers->all() as $s) {
                    if (mb_strtolower($s['supplier_name']) === mb_strtolower($name)
                        && $s['supplier_id'] !== ($existing['supplier_id'] ?? null)) {
                        $e['supplier_name'] = 'Nama pemasok sudah ada.';
                        break;
                    }
                }
            }
            if ($e) {
                throw new ValidationException($e);
            }

            $fields = ['supplier_name' => $name, 'phone' => $phone, 'address' => $address, 'notes' => $notes];
            $now = date('Y-m-d H:i:s');

            if ($existing === null) {
                $newId = IdGenerator::make('SUP');
                $this->suppliers->create($fields + ['supplier_id' => $newId, 'created_at' => $now, 'updated_at' => $now]);
                $this->audit->log($userId, 'supplier.create', 'supplier', $newId, null, $fields);
                return $newId;
            }

            $old = [];
            $new = [];
            foreach ($fields as $k => $v) {
                if ((string) $existing[$k] !== $v) {
                    $old[$k] = $existing[$k];
                    $new[$k] = $v;
                }
            }
            if ($new !== []) {
                $this->suppliers->update((int) $existing['_row'], $new + ['updated_at' => $now]);
                $this->audit->log($userId, 'supplier.update', 'supplier', $existing['supplier_id'], $old, $new);
            }
            return $existing['supplier_id'];
        });
    }
}
