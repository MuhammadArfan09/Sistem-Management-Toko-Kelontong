<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Services;
use App\Core\View;
use App\Helpers\Response;
use App\Middleware\RoleMiddleware;
use App\Services\ValidationException;
use Throwable;

final class ReportController
{
    /** GET /reports (owner) */
    public function index(): void
    {
        $user = RoleMiddleware::require(['owner']);

        $valid = fn (string $d) => preg_match('/^\d{4}-\d{2}-\d{2}$/', $d) && strtotime($d) !== false;
        $from = (string) ($_GET['from'] ?? '');
        $to = (string) ($_GET['to'] ?? '');
        $from = $valid($from) ? $from : date('Y-m-01');
        $to = $valid($to) ? $to : date('Y-m-d');

        $error = null;
        $report = null;
        try {
            $svc = Services::report();
            $report = $svc->summary($from, $to);
            $snapshot = $svc->snapshot();
        } catch (ValidationException $e) {
            $error = $e->errors['_'] ?? 'Rentang tanggal tidak valid.';
        } catch (Throwable $e) {
            error_log('Laporan (sistem): ' . $e->getMessage());
            Response::abort(503, 'Tidak dapat membaca data. Periksa koneksi internet lalu muat ulang halaman.');
        }

        View::render('pages/reports', [
            'title'    => 'Laporan',
            'user'     => $user,
            'wide'     => true,
            'from'     => $from,
            'to'       => $to,
            'r'        => $report,
            'snapshot' => $snapshot ?? null,
            'error'    => $error,
            'scripts'  => ['/assets/vendor/chart.umd.js', '/assets/js/charts.js'],
        ]);
    }
}
