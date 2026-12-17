<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Services;
use App\Core\Session;
use App\Core\View;
use App\Helpers\Response;
use App\Middleware\CsrfMiddleware;
use App\Middleware\RoleMiddleware;
use App\Services\InventoryService;
use App\Services\ValidationException;
use Throwable;

final class InventoryController
{
    /** GET /inventory : ringkasan + daftar stok (owner). */
    public function index(): void
    {
        $user = RoleMiddleware::require(['owner']);

        $stock = (string) ($_GET['stock'] ?? '');
        $filters = [
            'q'           => trim((string) ($_GET['q'] ?? '')),
            'category_id' => trim((string) ($_GET['category_id'] ?? '')),
            'status'      => 'active',
            'stock'       => in_array($stock, ['low', 'out'], true) ? $stock : '',
            'page'        => max(1, (int) ($_GET['page'] ?? 1)),
        ];

        try {
            $products = Services::product();
            $result = $products->listProducts($filters, true);
            $categories = $products->categoryOptions(false);
            $summary = Services::inventory()->summary();
        } catch (Throwable $e) {
            $this->systemError($e);
        }

        View::render('pages/inventory', [
            'title'      => 'Inventaris',
            'user'       => $user,
            'filters'    => $filters,
            'result'     => $result,
            'categories' => $categories,
            'summary'    => $summary,
        ]);
    }

    /** GET /inventory/adjust?id=... */
    public function adjustForm(): void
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

        $flash = Session::pullInput();

        View::render('pages/inventory-adjust', [
            'title'   => 'Sesuaikan Stok',
            'user'    => $user,
            'product' => $product,
            'values'  => $flash['old'],
            'errors'  => $flash['errors'],
            'reasons' => InventoryService::REASONS,
            'once'    => Session::issueOnce(),
        ]);
    }

    /** POST /inventory/adjust */
    public function adjust(): void
    {
        CsrfMiddleware::verify();
        $user = RoleMiddleware::require(['owner']);

        $id = (string) ($_POST['product_id'] ?? '');
        $input = [
            'new_stock' => (string) ($_POST['new_stock'] ?? ''),
            'reason'    => (string) ($_POST['reason'] ?? ''),
            'note'      => (string) ($_POST['note'] ?? ''),
        ];
        $back = '/inventory/adjust?id=' . rawurlencode($id);

        if (!Session::consumeOnce((string) ($_POST['once'] ?? ''))) {
            Session::flash('error', 'Formulir ini sudah dikirim atau kedaluwarsa. Periksa riwayat stok sebelum mengulang.');
            Response::redirect('/inventory/movements?product_id=' . rawurlencode($id));
        }

        try {
            $r = Services::inventory()->adjust($id, $input['new_stock'], $input['reason'], $input['note'], $user['user_id']);
            Session::flash('success', 'Stok disesuaikan: ' . $r['before'] . ' → ' . $r['after'] . '.');
            Response::redirect('/inventory');
        } catch (ValidationException $e) {
            Session::flashInput($input, $e->errors);
            if (isset($e->errors['_'])) {
                Session::flash('error', $e->errors['_']);
            }
            Response::redirect($back);
        } catch (Throwable $e) {
            error_log('Penyesuaian stok gagal: ' . $e->getMessage());
            Session::flashInput($input, []);
            Session::flash('error', 'Gagal menyimpan. Periksa riwayat stok untuk memastikan apakah perubahan sudah tercatat sebelum mengulang.');
            Response::redirect('/inventory/movements?product_id=' . rawurlencode($id));
        }
    }

    /** GET /inventory/movements */
    public function movements(): void
    {
        $user = RoleMiddleware::require(['owner']);

        $type = (string) ($_GET['type'] ?? '');
        $filters = [
            'product_id' => trim((string) ($_GET['product_id'] ?? '')),
            'type'       => in_array($type, ['IN', 'OUT', 'ADJUSTMENT'], true) ? $type : '',
            'page'       => max(1, (int) ($_GET['page'] ?? 1)),
        ];

        try {
            $result = Services::inventory()->movements($filters);
            $productList = Services::product()->listProducts(['status' => 'all', 'page' => 1], true);
            $options = $productList['items'];
            // listProducts memotong per halaman; untuk dropdown ambil semua halaman
            for ($p = 2; $p <= $productList['pages']; $p++) {
                $options = array_merge($options, Services::product()->listProducts(['status' => 'all', 'page' => $p], true)['items']);
            }
        } catch (Throwable $e) {
            $this->systemError($e);
        }

        View::render('pages/inventory-movements', [
            'title'    => 'Riwayat Stok',
            'user'     => $user,
            'filters'  => $filters,
            'result'   => $result,
            'products' => $options,
        ]);
    }

    private function systemError(Throwable $e): never
    {
        error_log('Inventaris (sistem): ' . $e->getMessage());
        $msg = 'Tidak dapat membaca data. Periksa koneksi internet lalu muat ulang halaman.';
        if (!empty($GLOBALS['config']['app']['debug'])) {
            $msg .= ' [' . $e->getMessage() . ']';
        }
        Response::abort(503, $msg);
    }
}
