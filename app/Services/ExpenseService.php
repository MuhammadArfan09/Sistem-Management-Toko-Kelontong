<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Lock;
use App\Helpers\IdGenerator;
use App\Repositories\ExpenseRepository;

/**
 * Pengeluaran operasional toko (listrik, gaji, sewa, dsb.). Tidak ada hapus:
 * kesalahan diperbaiki lewat Ubah, dan setiap perubahan tercatat di Audit_Logs.
 * Pembelian barang dagangan TIDAK dicatat di sini (itu menu Pembelian).
 */
class ExpenseService
{
    public const CATEGORIES = [
        'listrik' => 'Listrik', 'air' => 'Air', 'sewa' => 'Sewa tempat', 'gaji' => 'Gaji / upah',
        'transport' => 'Transport / bensin', 'kemasan' => 'Plastik / kemasan', 'perawatan' => 'Perawatan / perbaikan',
        'lainnya' => 'Lainnya',
    ];
    private const MAX_AMOUNT = 1000000000;

    public function __construct(private \App\Repositories\ExpenseRepository $expenses, private AuditLogger $audit)
    {
    }

    public function find(string $id): ?array
    {
        return $this->expenses->find($id);
    }

    /**
     * @param array{from:string,to:string,category?:string} $f
     * @return array{items:array,total:int,by_category:array<string,int>}
     */
    public function listing(array $f): array
    {
        $items = [];
        $total = 0;
        $by = [];
        foreach ($this->expenses->all() as $e) {
            if ($e['expense_date'] < $f['from'] || $e['expense_date'] > $f['to']) {
                continue;
            }
            if (($f['category'] ?? '') !== '' && $e['expense_category'] !== $f['category']) {
                continue;
            }
            $amt = (int) round((float) $e['amount']);
            $total += $amt;
            $by[$e['expense_category']] = ($by[$e['expense_category']] ?? 0) + $amt;
            $items[] = $e;
        }
        usort($items, fn ($a, $b) => [$b['expense_date'], $b['_row']] <=> [$a['expense_date'], $a['_row']]);
        arsort($by);
        return ['items' => $items, 'total' => $total, 'by_category' => $by];
    }

    /**
     * @param array{expense_date?:string,expense_category?:string,description?:string,amount?:string} $in
     * @throws ValidationException
     */
    public function save(?string $id, array $in, string $userId): string
    {
        return Lock::run(function () use ($id, $in, $userId) {
            $date = trim((string) ($in['expense_date'] ?? ''));
            $cat = trim((string) ($in['expense_category'] ?? ''));
            $desc = trim(preg_replace('/\s+/u', ' ', (string) ($in['description'] ?? '')));
            $e = [];

            $ts = preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) ? strtotime($date) : false;
            if ($ts === false || date('Y-m-d', $ts) !== $date) {
                $e['expense_date'] = 'Tanggal tidak valid.';
            } elseif ($date > date('Y-m-d') || $date < date('Y-m-d', strtotime('-400 days'))) {
                $e['expense_date'] = 'Tanggal tidak boleh di masa depan atau lebih dari 400 hari lalu.';
            }
            if (!isset(self::CATEGORIES[$cat])) {
                $e['expense_category'] = 'Pilih kategori pengeluaran.';
            }
            if (mb_strlen($desc) < 2 || mb_strlen($desc) > 200) {
                $e['description'] = 'Keterangan 2-200 karakter.';
            }
            $amount = ProductService::parseMoney((string) ($in['amount'] ?? ''));
            if ($amount === null || $amount <= 0 || $amount > self::MAX_AMOUNT) {
                $e['amount'] = 'Jumlah harus angka bulat Rupiah lebih dari 0.';
            }

            $existing = null;
            if ($id !== null && $id !== '') {
                $existing = $this->expenses->find($id);
                if ($existing === null) {
                    throw new ValidationException(['_' => 'Pengeluaran tidak ditemukan.']);
                }
            }
            if ($e) {
                throw new ValidationException($e);
            }

            $fields = ['expense_date' => $date, 'expense_category' => $cat, 'description' => $desc, 'amount' => $amount];

            if ($existing === null) {
                $newId = IdGenerator::make('EXP');
                $this->expenses->append($fields + [
                    'expense_id' => $newId, 'user_id' => $userId, 'created_at' => date('Y-m-d H:i:s'),
                ]);
                $this->audit->log($userId, 'expense.create', 'expense', $newId, null, $fields);
                return $newId;
            }

            $old = [];
            $new = [];
            foreach ($fields as $k => $v) {
                if ((string) $existing[$k] !== (string) $v) {
                    $old[$k] = $existing[$k];
                    $new[$k] = $v;
                }
            }
            if ($new !== []) {
                $this->expenses->update((int) $existing['_row'], $new);
                $this->audit->log($userId, 'expense.update', 'expense', $existing['expense_id'], $old, $new);
            }
            return $existing['expense_id'];
        });
    }
}
