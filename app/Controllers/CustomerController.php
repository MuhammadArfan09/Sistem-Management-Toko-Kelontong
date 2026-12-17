<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Services;
use App\Core\Session;
use App\Core\View;
use App\Helpers\Response;
use App\Middleware\AuthMiddleware;
use App\Middleware\CsrfMiddleware;
use App\Middleware\RoleMiddleware;
use App\Services\ValidationException;
use Throwable;

/**
 * Pelanggan. Owner mengelola semua; kasir hanya dapat menambah pelanggan cepat dari layar kasir.
 */
final class CustomerController
{
    /** GET /customers (owner) */
    public function index(): void
    {
        $user = RoleMiddleware::require(['owner']);

        try {
            $customers = Services::customer()->all();
            $owed = Services::receivable()->outstandingByCustomer();
        } catch (Throwable $e) {
            $this->systemError($e);
        }

        $q = trim((string) ($_GET['q'] ?? ''));
        if ($q !== '') {
            $needle = mb_strtolower($q);
            $customers = array_values(array_filter($customers, fn ($c) => str_contains(
                mb_strtolower($c['customer_name'] . ' ' . $c['phone']), $needle)));
        }

        $flash = Session::pullInput();
        $editId = (string) ($_GET['edit'] ?? '');
        $editing = null;
        foreach ($customers as $c) {
            if ($c['customer_id'] === $editId) {
                $editing = $c;
            }
        }

        View::render('pages/customers', [
            'title'     => 'Pelanggan',
            'user'      => $user,
            'customers' => $customers,
            'owed'      => $owed,
            'q'         => $q,
            'editing'   => $editing,
            'values'    => $flash['old'] !== [] ? $flash['old'] : ($editing ?? []),
            'errors'    => $flash['errors'],
        ]);
    }

    /** GET /customers/view?id= (owner) */
    public function show(): void
    {
        $user = RoleMiddleware::require(['owner']);
        try {
            $customer = Services::customer()->find((string) ($_GET['id'] ?? ''));
            $rows = $customer ? Services::receivable()->forCustomer($customer['customer_id']) : [];
        } catch (Throwable $e) {
            $this->systemError($e);
        }
        if ($customer === null) {
            Response::abort(404, 'Pelanggan tidak ditemukan.');
        }
        View::render('pages/customer-detail', [
            'title'    => $customer['customer_name'],
            'user'     => $user,
            'customer' => $customer,
            'rows'     => $rows,
        ]);
    }

    /** POST /customers/save (owner) */
    public function save(): void
    {
        CsrfMiddleware::verify();
        $user = RoleMiddleware::require(['owner']);

        $id = trim((string) ($_POST['customer_id'] ?? ''));
        $input = [];
        foreach (['customer_name', 'phone', 'address', 'notes'] as $k) {
            $input[$k] = (string) ($_POST[$k] ?? '');
        }
        $back = $id === '' ? '/customers' : '/customers?edit=' . rawurlencode($id);

        try {
            Services::customer()->save($id === '' ? null : $id, $input, $user['user_id']);
            Session::flash('success', $id === '' ? 'Pelanggan ditambahkan.' : 'Pelanggan diperbarui.');
            Response::redirect('/customers');
        } catch (ValidationException $e) {
            Session::flashInput($input + ['customer_id' => $id], $e->errors);
            if (isset($e->errors['_'])) {
                Session::flash('error', $e->errors['_']);
            }
            Response::redirect($back);
        } catch (Throwable $e) {
            error_log('Simpan pelanggan gagal: ' . $e->getMessage());
            Session::flashInput($input + ['customer_id' => $id], []);
            Session::flash('error', 'Gagal menyimpan. Periksa koneksi internet lalu coba lagi.');
            Response::redirect($back);
        }
    }

    /** GET /api/pos/customers (owner dan kasir) */
    public function posList(): void
    {
        AuthMiddleware::require();
        try {
            Response::json(['ok' => true, 'items' => Services::customer()->posOptions()]);
        } catch (Throwable $e) {
            error_log('Daftar pelanggan kasir gagal: ' . $e->getMessage());
            Response::json(['ok' => false, 'message' => 'Tidak dapat membaca daftar pelanggan.'], 503);
        }
    }

    /** POST /api/customers (JSON; owner dan kasir): tambah cepat dari kasir. */
    public function quickAdd(): void
    {
        CsrfMiddleware::verify();
        $user = AuthMiddleware::require();

        $in = json_decode((string) file_get_contents('php://input', false, null, 0, 8192), true);
        if (!is_array($in)) {
            Response::json(['ok' => false, 'message' => 'Data tidak valid.'], 400);
        }
        $input = ['customer_name' => (string) ($in['customer_name'] ?? ''), 'phone' => (string) ($in['phone'] ?? '')];
        try {
            $id = Services::customer()->save(null, $input, $user['user_id']);
            Response::json(['ok' => true, 'customer' => [
                'id' => $id, 'name' => trim(preg_replace('/\s+/u', ' ', $input['customer_name'])), 'phone' => trim($input['phone']),
            ]]);
        } catch (ValidationException $e) {
            Response::json(['ok' => false, 'message' => 'Pelanggan belum bisa disimpan.', 'errors' => $e->errors], 422);
        } catch (Throwable $e) {
            error_log('Tambah pelanggan kasir gagal: ' . $e->getMessage());
            Response::json(['ok' => false, 'message' => 'Gagal menyimpan pelanggan. Periksa koneksi internet.'], 500);
        }
    }

    private function systemError(Throwable $e): never
    {
        error_log('Pelanggan (sistem): ' . $e->getMessage());
        Response::abort(503, 'Tidak dapat membaca data. Periksa koneksi internet lalu muat ulang halaman.');
    }
}
