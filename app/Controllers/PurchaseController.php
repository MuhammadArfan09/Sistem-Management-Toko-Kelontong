<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Services;
use App\Core\Session;
use App\Core\View;
use App\Helpers\Response;
use App\Middleware\CsrfMiddleware;
use App\Middleware\RoleMiddleware;
use App\Services\ValidationException;
use RuntimeException;
use Throwable;

/**
 * Pembelian barang dari pemasok (owner).
 */
final class PurchaseController
{
    /** GET /purchases */
    public function index(): void
    {
        $user = RoleMiddleware::require(['owner']);

        $valid = fn (string $d) => preg_match('/^\d{4}-\d{2}-\d{2}$/', $d) && strtotime($d) !== false;
        $from = (string) ($_GET['from'] ?? '');
        $to = (string) ($_GET['to'] ?? '');
        $filters = [
            'from'        => $valid($from) ? $from : date('Y-m-01'),
            'to'          => $valid($to) ? $to : date('Y-m-d'),
            'supplier_id' => trim((string) ($_GET['supplier_id'] ?? '')),
            'page'        => max(1, (int) ($_GET['page'] ?? 1)),
        ];
        if ($filters['from'] > $filters['to']) {
            [$filters['from'], $filters['to']] = [$filters['to'], $filters['from']];
        }

        try {
            $result = Services::purchase()->history($filters);
            $suppliers = Services::supplier()->all();
        } catch (Throwable $e) {
            $this->systemError($e);
        }

        View::render('pages/purchases', [
            'title'     => 'Pembelian',
            'user'      => $user,
            'filters'   => $filters,
            'result'    => $result,
            'suppliers' => $suppliers,
        ]);
    }

    /** GET /purchases/create */
    public function create(): void
    {
        $user = RoleMiddleware::require(['owner']);

        try {
            $suppliers = Services::supplier()->all();
            $products = Services::purchase()->productOptions();
        } catch (Throwable $e) {
            $this->systemError($e);
        }

        $flash = Session::pullInput();
        $old = $flash['old'];
        $values = [
            'supplier_id'     => $old['supplier_id'] ?? '',
            'purchase_date'   => $old['purchase_date'] ?? date('Y-m-d'),
            'notes'           => $old['notes'] ?? '',
            // kunci sama dipertahankan setelah gangguan, supaya mengulang tidak ganda
            'idempotency_key' => $old['idempotency_key'] ?? bin2hex(random_bytes(16)),
            'items'           => $old['items'] ?? [],
        ];

        View::render('pages/purchase-form', [
            'title'     => 'Catat Pembelian',
            'user'      => $user,
            'wide'      => true,
            'scripts'   => ['/assets/js/purchases.js'],
            'suppliers' => $suppliers,
            'products'  => $products,
            'values'    => $values,
            'errors'    => $flash['errors'],
        ]);
    }

    /** POST /purchases */
    public function store(): void
    {
        CsrfMiddleware::verify();
        $user = RoleMiddleware::require(['owner']);

        $items = [];
        foreach ((array) ($_POST['items'] ?? []) as $row) {
            if (is_array($row)) {
                $items[] = [
                    'product_id' => (string) ($row['product_id'] ?? ''),
                    'quantity'   => (string) ($row['quantity'] ?? ''),
                    'price'      => (string) ($row['price'] ?? ''),
                ];
            }
        }
        $input = [
            'supplier_id'     => (string) ($_POST['supplier_id'] ?? ''),
            'purchase_date'   => (string) ($_POST['purchase_date'] ?? ''),
            'notes'           => (string) ($_POST['notes'] ?? ''),
            'idempotency_key' => (string) ($_POST['idempotency_key'] ?? ''),
            'items'           => $items,
        ];

        try {
            $r = Services::purchase()->create($input, $user['user_id']);
            Session::flash('success', $r['duplicate']
                ? 'Pembelian ini sudah tercatat sebelumnya (tidak dicatat dua kali).'
                : 'Pembelian dicatat. Stok dan modal rata-rata sudah diperbarui.');
            Response::redirect('/purchases/view?id=' . rawurlencode($r['purchase_id']));
        } catch (ValidationException $e) {
            Session::flashInput($input, $e->errors);
            Response::redirect('/purchases/create');
        } catch (Throwable $e) {
            error_log('Simpan pembelian gagal: ' . $e->getMessage());
            Session::flashInput($input, []);
            $partial = $e instanceof RuntimeException && str_contains($e->getMessage(), 'tersimpan sebagian');
            Session::flash('error', $partial
                ? $e->getMessage()
                : 'Gagal menyimpan karena gangguan koneksi atau sistem. Periksa Riwayat Pembelian dulu; jika belum tercatat, kirim ulang (aman, tidak akan ganda).');
            Response::redirect($partial ? '/purchases' : '/purchases/create');
        }
    }

    /** GET /purchases/view?id=... */
    public function show(): void
    {
        $user = RoleMiddleware::require(['owner']);

        try {
            $data = Services::purchase()->detail((string) ($_GET['id'] ?? ''));
        } catch (Throwable $e) {
            $this->systemError($e);
        }
        if ($data === null) {
            Response::abort(404, 'Pembelian tidak ditemukan.');
        }

        View::render('pages/purchase-detail', $data + ['title' => 'Pembelian ' . $data['purchase']['purchase_number'], 'user' => $user]);
    }

    private function systemError(Throwable $e): never
    {
        error_log('Pembelian (sistem): ' . $e->getMessage());
        $msg = 'Tidak dapat membaca data. Periksa koneksi internet lalu muat ulang halaman.';
        if (!empty($GLOBALS['config']['app']['debug'])) {
            $msg .= ' [' . $e->getMessage() . ']';
        }
        Response::abort(503, $msg);
    }
}
