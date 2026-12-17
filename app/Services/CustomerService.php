<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Lock;
use App\Helpers\IdGenerator;
use App\Repositories\CustomerRepository;

class CustomerService
{
    public function __construct(private CustomerRepository $customers, private AuditLogger $audit)
    {
    }

    /** @return array<int,array<string,string>> urut nama */
    public function all(): array
    {
        $list = $this->customers->all();
        usort($list, fn ($a, $b) => strcmp(mb_strtolower($a['customer_name']), mb_strtolower($b['customer_name'])));
        return $list;
    }

    public function find(string $id): ?array
    {
        return $this->customers->find($id);
    }

    /** Daftar ringkas untuk pilihan di kasir. @return array<int,array{id:string,name:string,phone:string}> */
    public function posOptions(): array
    {
        return array_map(
            fn ($c) => ['id' => $c['customer_id'], 'name' => $c['customer_name'], 'phone' => $c['phone']],
            $this->all()
        );
    }

    /**
     * Membuat (id kosong) atau mengubah pelanggan. Dua pelanggan boleh bernama sama,
     * tetapi kombinasi nama + telepon harus unik agar tidak terduplikasi.
     * @param array{customer_name?:string,phone?:string,address?:string,notes?:string} $in
     * @throws ValidationException
     */
    public function save(?string $id, array $in, string $userId): string
    {
        return Lock::run(function () use ($id, $in, $userId) {
            $name = trim(preg_replace('/\s+/u', ' ', (string) ($in['customer_name'] ?? '')));
            $phone = trim((string) ($in['phone'] ?? ''));
            $address = trim((string) ($in['address'] ?? ''));
            $notes = trim((string) ($in['notes'] ?? ''));
            $e = [];

            if (mb_strlen($name) < 2 || mb_strlen($name) > 100) {
                $e['customer_name'] = 'Nama pelanggan 2-100 karakter.';
            }
            if ($phone !== '' && !preg_match('/^[0-9+() -]{6,20}$/', $phone)) {
                $e['phone'] = 'Nomor HP 6-20 karakter (angka, +, strip, spasi).';
            }
            if (mb_strlen($address) > 200) {
                $e['address'] = 'Alamat maksimal 200 karakter.';
            }
            if (mb_strlen($notes) > 200) {
                $e['notes'] = 'Catatan maksimal 200 karakter.';
            }

            $existing = null;
            if ($id !== null && $id !== '') {
                $existing = $this->customers->find($id);
                if ($existing === null) {
                    throw new ValidationException(['_' => 'Pelanggan tidak ditemukan.']);
                }
            }

            if (!isset($e['customer_name'])) {
                foreach ($this->customers->all() as $c) {
                    if (mb_strtolower($c['customer_name']) === mb_strtolower($name)
                        && preg_replace('/\D/', '', $c['phone']) === preg_replace('/\D/', '', $phone)
                        && $c['customer_id'] !== ($existing['customer_id'] ?? null)) {
                        $e['customer_name'] = 'Pelanggan dengan nama dan nomor HP yang sama sudah ada.';
                        break;
                    }
                }
            }
            if ($e) {
                throw new ValidationException($e);
            }

            $fields = ['customer_name' => $name, 'phone' => $phone, 'address' => $address, 'notes' => $notes];
            $now = date('Y-m-d H:i:s');

            if ($existing === null) {
                $newId = IdGenerator::make('CUS');
                $this->customers->create($fields + ['customer_id' => $newId, 'created_at' => $now, 'updated_at' => $now]);
                $this->audit->log($userId, 'customer.create', 'customer', $newId, null, $fields);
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
                $this->customers->update((int) $existing['_row'], $new + ['updated_at' => $now]);
                $this->audit->log($userId, 'customer.update', 'customer', $existing['customer_id'], $old, $new);
            }
            return $existing['customer_id'];
        });
    }
}
