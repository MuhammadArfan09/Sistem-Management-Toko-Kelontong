<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Services;
use App\Core\View;
use App\Helpers\Response;
use App\Middleware\AuthMiddleware;
use App\Middleware\CsrfMiddleware;
use App\Services\ValidationException;
use Throwable;

/**
 * Halaman kasir dan API-nya (owner dan kasir).
 */
final class CashierController
{
    /** GET /cashier */
    public function page(): void
    {
        $user = AuthMiddleware::require();

        View::render('pages/cashier', [
            'title'   => 'Kasir',
            'user'    => $user,
            'isOwner' => $user['role'] === 'owner',
            'wide'    => true,
            'scripts' => ['/assets/js/cashier.js'],
        ]);
    }

    /** GET /api/pos/products */
    public function products(): void
    {
        AuthMiddleware::require();
        try {
            $cats = array_map(
                fn ($c) => ['id' => $c['category_id'], 'name' => $c['category_name']],
                Services::product()->categoryOptions(true)
            );
            Response::json(['ok' => true, 'items' => Services::sales()->posProducts(), 'categories' => $cats]);
        } catch (Throwable $e) {
            error_log('POS produk gagal: ' . $e->getMessage());
            Response::json(['ok' => false, 'message' => 'Tidak dapat membaca data produk. Periksa koneksi internet.'], 503);
        }
    }

    /** POST /api/sales  (JSON) */
    public function store(): void
    {
        CsrfMiddleware::verify();
        $user = AuthMiddleware::require();

        $raw = file_get_contents('php://input', false, null, 0, 262144);
        $in = json_decode((string) $raw, true);
        if (!is_array($in)) {
            Response::json(['ok' => false, 'message' => 'Data transaksi tidak valid.'], 400);
        }

        try {
            $r = Services::sales()->checkout($in, $user);
            Response::json(['ok' => true] + $r);
        } catch (ValidationException $e) {
            Response::json(['ok' => false, 'message' => 'Transaksi belum bisa disimpan.', 'errors' => $e->errors], 422);
        } catch (Throwable $e) {
            error_log('Checkout gagal: ' . $e->getMessage());
            $msg = $e instanceof \RuntimeException && str_contains($e->getMessage(), 'tersimpan sebagian')
                ? $e->getMessage()
                : 'Transaksi gagal disimpan karena gangguan koneksi atau sistem. Periksa status sebelum mengulang.';
            if (!empty($GLOBALS['config']['app']['debug'])) {
                $msg .= ' [' . $e->getMessage() . ']';
            }
            Response::json(['ok' => false, 'message' => $msg, 'unknown' => true], 500);
        }
    }

    /** GET /api/sales/status?key=... : apakah transaksi dengan kunci ini sudah tersimpan? */
    public function status(): void
    {
        $user = AuthMiddleware::require();
        try {
            $r = Services::sales()->statusByKey((string) ($_GET['key'] ?? ''), $user);
            Response::json(['ok' => true] + $r);
        } catch (Throwable $e) {
            error_log('Status transaksi gagal: ' . $e->getMessage());
            Response::json(['ok' => false, 'message' => 'Tidak dapat memeriksa status transaksi.'], 503);
        }
    }
}
