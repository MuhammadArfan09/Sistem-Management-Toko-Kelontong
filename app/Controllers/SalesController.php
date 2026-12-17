<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Services;
use App\Core\View;
use App\Helpers\Response;
use App\Middleware\AuthMiddleware;
use App\Services\ValidationException;
use Throwable;

/**
 * Nota dan riwayat transaksi (owner: semua; kasir: miliknya sendiri).
 */
final class SalesController
{
    /** GET /sales/receipt?id=... */
    public function receipt(): void
    {
        $user = AuthMiddleware::require();

        try {
            $data = Services::sales()->receipt((string) ($_GET['id'] ?? ''), $user);
        } catch (ValidationException $e) {
            Response::abort(403, $e->getMessage());
        } catch (Throwable $e) {
            $this->systemError($e);
        }
        if ($data === null) {
            Response::abort(404, 'Transaksi tidak ditemukan.');
        }

        View::render('pages/receipt', $data + [
            'title'    => 'Nota ' . $data['sale']['invoice_number'],
            'user'     => $user,
            'justDone' => ($_GET['new'] ?? '') === '1',
        ]);
    }

    /** GET /sales */
    public function history(): void
    {
        $user = AuthMiddleware::require();

        $valid = fn (string $d) => preg_match('/^\d{4}-\d{2}-\d{2}$/', $d) && strtotime($d) !== false;
        $from = (string) ($_GET['from'] ?? '');
        $to = (string) ($_GET['to'] ?? '');
        $today = date('Y-m-d');
        $filters = [
            'from' => $valid($from) ? $from : $today,
            'to'   => $valid($to) ? $to : $today,
            'q'    => trim((string) ($_GET['q'] ?? '')),
            'page' => max(1, (int) ($_GET['page'] ?? 1)),
        ];
        if ($filters['from'] > $filters['to']) {
            [$filters['from'], $filters['to']] = [$filters['to'], $filters['from']];
        }

        try {
            $result = Services::sales()->history($filters, $user);
        } catch (Throwable $e) {
            $this->systemError($e);
        }

        View::render('pages/sales-history', [
            'title'   => 'Riwayat Transaksi',
            'user'    => $user,
            'isOwner' => $user['role'] === 'owner',
            'filters' => $filters,
            'result'  => $result,
        ]);
    }

    private function systemError(Throwable $e): never
    {
        error_log('Penjualan (sistem): ' . $e->getMessage());
        $msg = 'Tidak dapat membaca data. Periksa koneksi internet lalu muat ulang halaman.';
        if (!empty($GLOBALS['config']['app']['debug'])) {
            $msg .= ' [' . $e->getMessage() . ']';
        }
        Response::abort(503, $msg);
    }
}
