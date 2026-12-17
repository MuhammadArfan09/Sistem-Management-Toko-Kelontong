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

final class ProductController
{
    /** GET /products : owner dan kasir (kasir tanpa kolom modal, hanya produk aktif). */
    public function index(): void
    {
        $user = AuthMiddleware::require();
        $isOwner = $user['role'] === 'owner';

        $status = (string) ($_GET['status'] ?? 'active');
        $stock = (string) ($_GET['stock'] ?? '');
        $filters = [
            'q'           => trim((string) ($_GET['q'] ?? '')),
            'category_id' => trim((string) ($_GET['category_id'] ?? '')),
            'status'      => $isOwner && in_array($status, ['active', 'inactive', 'all'], true) ? $status : 'active',
            'stock'       => in_array($stock, ['low', 'out'], true) ? $stock : '',
            'page'        => max(1, (int) ($_GET['page'] ?? 1)),
        ];

        try {
            $svc = Services::product();
            $result = $svc->listProducts($filters, $isOwner);
            $categories = $svc->categoryOptions(false);
        } catch (Throwable $e) {
            $this->systemError($e);
        }

        View::render('pages/products', [
            'title'      => $isOwner ? 'Produk' : 'Produk dan Stok',
            'user'       => $user,
            'isOwner'    => $isOwner,
            'filters'    => $filters,
            'result'     => $result,
            'categories' => $categories,
        ]);
    }

    /** GET /products/create */
    public function create(): void
    {
        $user = RoleMiddleware::require(['owner']);
        $this->renderForm($user, null, [
            'allow_decimal_quantity' => 'FALSE',
            'minimum_stock'          => '0',
            'average_cost'           => '0',
            'selling_price'          => '0',
        ]);
    }

    /** GET /products/edit?id=... */
    public function edit(): void
    {
        $user = RoleMiddleware::require(['owner']);
        try {
            $product = Services::product()->find((string) ($_GET['id'] ?? ''));
        } catch (Throwable $e) {
            $this->systemError($e);
        }
        if ($product === null) {
            Response::abort(404, 'Produk tidak ditemukan.');
        }
        $this->renderForm($user, $product, $product);
    }

    /** POST /products : simpan produk baru. */
    public function store(): void
    {
        $this->save(null, '/products/create');
    }

    /** POST /products/update */
    public function update(): void
    {
        $id = (string) ($_POST['product_id'] ?? '');
        $this->save($id, '/products/edit?id=' . rawurlencode($id));
    }

    /** POST /products/toggle : aktifkan / nonaktifkan. */
    public function toggle(): void
    {
        CsrfMiddleware::verify();
        $user = RoleMiddleware::require(['owner']);

        $id = (string) ($_POST['product_id'] ?? '');
        $active = ($_POST['active'] ?? '') === '1';

        try {
            Services::product()->setActive($id, $active, $user['user_id']);
            Session::flash('success', $active ? 'Produk diaktifkan.' : 'Produk dinonaktifkan. Riwayat penjualan tetap tersimpan.');
        } catch (ValidationException $e) {
            Session::flash('error', $e->getMessage());
        } catch (Throwable $e) {
            error_log('Toggle produk gagal: ' . $e->getMessage());
            Session::flash('error', 'Gagal menyimpan perubahan. Periksa koneksi internet lalu coba lagi.');
        }

        $back = (string) ($_POST['back'] ?? '/products');
        Response::redirect(str_starts_with($back, '/products') ? $back : '/products');
    }

    private function save(?string $id, string $backOnError): void
    {
        CsrfMiddleware::verify();
        $user = RoleMiddleware::require(['owner']);

        $input = [
            'product_name'           => $_POST['product_name'] ?? '',
            'category_id'            => $_POST['category_id'] ?? '',
            'sku'                    => $_POST['sku'] ?? '',
            'barcode'                => $_POST['barcode'] ?? '',
            'unit'                   => $_POST['unit'] ?? '',
            'average_cost'           => $_POST['average_cost'] ?? '',
            'selling_price'          => $_POST['selling_price'] ?? '',
            'minimum_stock'          => $_POST['minimum_stock'] ?? '',
            'allow_decimal_quantity' => !empty($_POST['allow_decimal_quantity']),
        ];

        try {
            Services::product()->save($id, $input, $user['user_id']);
            Session::flash('success', $id === null ? 'Produk ditambahkan.' : 'Perubahan produk disimpan.');
            Response::redirect('/products');
        } catch (ValidationException $e) {
            $input['allow_decimal_quantity'] = $input['allow_decimal_quantity'] ? 'TRUE' : 'FALSE';
            Session::flashInput($input, $e->errors);
            if (isset($e->errors['_'])) {
                Session::flash('error', $e->errors['_']);
            }
            Response::redirect($backOnError);
        } catch (Throwable $e) {
            error_log('Simpan produk gagal: ' . $e->getMessage());
            $input['allow_decimal_quantity'] = $input['allow_decimal_quantity'] ? 'TRUE' : 'FALSE';
            Session::flashInput($input, []);
            Session::flash('error', 'Gagal menyimpan. Periksa koneksi internet lalu coba lagi.');
            Response::redirect($backOnError);
        }
    }

    private function renderForm(array $user, ?array $product, array $defaults): void
    {
        try {
            $categories = Services::product()->categoryOptions(true);
        } catch (Throwable $e) {
            $this->systemError($e);
        }

        $flash = Session::pullInput();
        $values = $flash['old'] !== [] ? $flash['old'] : $defaults;

        View::render('pages/product-form', [
            'title'      => $product === null ? 'Tambah Produk' : 'Ubah Produk',
            'user'       => $user,
            'product'    => $product,
            'values'     => $values,
            'errors'     => $flash['errors'],
            'categories' => $categories,
        ]);
    }

    private function systemError(Throwable $e): never
    {
        error_log('Produk (sistem): ' . $e->getMessage());
        $msg = 'Tidak dapat membaca data. Periksa koneksi internet lalu muat ulang halaman.';
        if (!empty($GLOBALS['config']['app']['debug'])) {
            $msg .= ' [' . $e->getMessage() . ']';
        }
        Response::abort(503, $msg);
    }
}
