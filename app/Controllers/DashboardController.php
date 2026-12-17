<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Services;
use App\Core\View;
use App\Middleware\AuthMiddleware;
use Throwable;

/**
 * Dashboard: pemilik melihat ringkasan toko; kasir melihat ringkasan transaksinya hari ini.
 * Bila Google Sheets sedang tidak terjangkau, halaman tetap terbuka dengan pesan (bukan layar error).
 */
final class DashboardController
{
    public function index(): void
    {
        $user = AuthMiddleware::require();
        $isOwner = $user['role'] === 'owner';
        $data = null;
        $loadError = false;

        try {
            $data = $isOwner ? Services::report()->dashboard() : Services::report()->cashierToday($user['user_id']);
        } catch (Throwable $e) {
            error_log('Dashboard gagal: ' . $e->getMessage());
            $loadError = true;
        }

        View::render('pages/dashboard', [
            'title'     => 'Dashboard',
            'user'      => $user,
            'isOwner'   => $isOwner,
            'dash'      => $data,
            'loadError' => $loadError,
            'scripts'   => $isOwner ? ['/assets/vendor/chart.umd.js', '/assets/js/charts.js'] : [],
        ]);
    }
}
