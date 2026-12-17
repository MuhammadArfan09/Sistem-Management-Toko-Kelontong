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

final class CategoryController
{
    /** GET /categories (owner) */
    public function index(): void
    {
        $user = RoleMiddleware::require(['owner']);

        try {
            $categories = Services::category()->all();
        } catch (Throwable $e) {
            error_log('Kategori (sistem): ' . $e->getMessage());
            Response::abort(503, 'Tidak dapat membaca data. Periksa koneksi internet lalu muat ulang halaman.');
        }

        $flash = Session::pullInput();
        $editId = (string) ($_GET['edit'] ?? '');
        $editing = null;
        foreach ($categories as $c) {
            if ($c['category_id'] === $editId) {
                $editing = $c;
            }
        }

        View::render('pages/categories', [
            'title'      => 'Kategori',
            'user'       => $user,
            'categories' => $categories,
            'editing'    => $editing,
            'values'     => $flash['old'] !== [] ? $flash['old'] : ($editing ?? []),
            'errors'     => $flash['errors'],
        ]);
    }

    /** POST /categories/save : tambah (category_id kosong) atau ubah. */
    public function save(): void
    {
        CsrfMiddleware::verify();
        $user = RoleMiddleware::require(['owner']);

        $id = trim((string) ($_POST['category_id'] ?? ''));
        $name = (string) ($_POST['category_name'] ?? '');
        $desc = (string) ($_POST['description'] ?? '');
        $back = $id === '' ? '/categories' : '/categories?edit=' . rawurlencode($id);

        try {
            Services::category()->save($id === '' ? null : $id, $name, $desc, $user['user_id']);
            Session::flash('success', $id === '' ? 'Kategori ditambahkan.' : 'Kategori diperbarui.');
            Response::redirect('/categories');
        } catch (ValidationException $e) {
            Session::flashInput(['category_name' => $name, 'description' => $desc, 'category_id' => $id], $e->errors);
            if (isset($e->errors['_'])) {
                Session::flash('error', $e->errors['_']);
            }
            Response::redirect($back);
        } catch (Throwable $e) {
            error_log('Simpan kategori gagal: ' . $e->getMessage());
            Session::flashInput(['category_name' => $name, 'description' => $desc, 'category_id' => $id], []);
            Session::flash('error', 'Gagal menyimpan. Periksa koneksi internet lalu coba lagi.');
            Response::redirect($back);
        }
    }

    /** POST /categories/toggle */
    public function toggle(): void
    {
        CsrfMiddleware::verify();
        $user = RoleMiddleware::require(['owner']);

        $id = (string) ($_POST['category_id'] ?? '');
        $active = ($_POST['active'] ?? '') === '1';

        try {
            Services::category()->setActive($id, $active, $user['user_id']);
            Session::flash('success', $active ? 'Kategori diaktifkan.' : 'Kategori dinonaktifkan.');
        } catch (ValidationException $e) {
            Session::flash('error', $e->getMessage());
        } catch (Throwable $e) {
            error_log('Toggle kategori gagal: ' . $e->getMessage());
            Session::flash('error', 'Gagal menyimpan perubahan. Periksa koneksi internet lalu coba lagi.');
        }
        Response::redirect('/categories');
    }
}
