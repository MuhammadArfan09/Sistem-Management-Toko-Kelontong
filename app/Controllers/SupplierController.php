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
use Throwable;

final class SupplierController
{
    /** GET /suppliers (owner) */
    public function index(): void
    {
        $user = RoleMiddleware::require(['owner']);

        try {
            $suppliers = Services::supplier()->all();
        } catch (Throwable $e) {
            error_log('Pemasok (sistem): ' . $e->getMessage());
            Response::abort(503, 'Tidak dapat membaca data. Periksa koneksi internet lalu muat ulang halaman.');
        }

        $flash = Session::pullInput();
        $editId = (string) ($_GET['edit'] ?? '');
        $editing = null;
        foreach ($suppliers as $s) {
            if ($s['supplier_id'] === $editId) {
                $editing = $s;
            }
        }

        View::render('pages/suppliers', [
            'title'     => 'Pemasok',
            'user'      => $user,
            'suppliers' => $suppliers,
            'editing'   => $editing,
            'values'    => $flash['old'] !== [] ? $flash['old'] : ($editing ?? []),
            'errors'    => $flash['errors'],
        ]);
    }

    /** POST /suppliers/save : tambah (supplier_id kosong) atau ubah. */
    public function save(): void
    {
        CsrfMiddleware::verify();
        $user = RoleMiddleware::require(['owner']);

        $id = trim((string) ($_POST['supplier_id'] ?? ''));
        $input = [
            'supplier_name' => (string) ($_POST['supplier_name'] ?? ''),
            'phone'         => (string) ($_POST['phone'] ?? ''),
            'address'       => (string) ($_POST['address'] ?? ''),
            'notes'         => (string) ($_POST['notes'] ?? ''),
        ];
        $back = $id === '' ? '/suppliers' : '/suppliers?edit=' . rawurlencode($id);

        try {
            Services::supplier()->save($id === '' ? null : $id, $input, $user['user_id']);
            Session::flash('success', $id === '' ? 'Pemasok ditambahkan.' : 'Pemasok diperbarui.');
            Response::redirect('/suppliers');
        } catch (ValidationException $e) {
            Session::flashInput($input + ['supplier_id' => $id], $e->errors);
            if (isset($e->errors['_'])) {
                Session::flash('error', $e->errors['_']);
            }
            Response::redirect($back);
        } catch (Throwable $e) {
            error_log('Simpan pemasok gagal: ' . $e->getMessage());
            Session::flashInput($input + ['supplier_id' => $id], []);
            Session::flash('error', 'Gagal menyimpan. Periksa koneksi internet lalu coba lagi.');
            Response::redirect($back);
        }
    }
}
