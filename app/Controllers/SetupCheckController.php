<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Env;
use App\Core\View;
use App\Helpers\Response;
use App\Middleware\CsrfMiddleware;
use App\Middleware\RoleMiddleware;
use App\Repositories\SheetsRepository;
use Throwable;

/**
 * Pengujian koneksi. Hanya owner yang sudah login, dan hanya saat APP_ENV=local.
 */
final class SetupCheckController
{
    private const TEST_SHEET = '_KoneksiTest';

    public function __construct()
    {
        if (Env::get('APP_ENV') !== 'local') {
            Response::abort(404, 'Halaman tidak tersedia.');
        }
        RoleMiddleware::require(['owner']);
    }

    /** GET /setup-check */
    public function page(): void
    {
        View::render('pages/setup-check', ['title' => 'Uji Koneksi']);
    }

    /** GET /api/sheets/ping : baca judul spreadsheet dan daftar sheet. */
    public function ping(): void
    {
        try {
            $info = (new SheetsRepository())->getSpreadsheetInfo();
            Response::json(['ok' => true, 'message' => 'Koneksi berhasil.', 'data' => $info]);
        } catch (Throwable $e) {
            Response::json(['ok' => false, 'message' => $e->getMessage()], 500);
        }
    }

    /** POST /api/sheets/write-test : tulis 1 baris ke _KoneksiTest lalu baca kembali. */
    public function writeTest(): void
    {
        CsrfMiddleware::verify();

        try {
            $repo = new SheetsRepository();
            $repo->ensureSheet(self::TEST_SHEET);
            $repo->ensureHeaders(self::TEST_SHEET, ['id', 'pesan', 'waktu']);

            $id = bin2hex(random_bytes(4));
            $repo->appendSheetRow(self::TEST_SHEET, [
                'id'    => $id,
                'pesan' => 'Tes tulis dari PHP',
                'waktu' => date('Y-m-d H:i:s'),
            ]);

            $found = $repo->findRowById(self::TEST_SHEET, 'id', $id);
            if ($found === null) {
                Response::json(['ok' => false, 'message' => 'Data ditulis tetapi tidak terbaca kembali.'], 500);
            }
            Response::json(['ok' => true, 'message' => 'Tulis dan baca berhasil.', 'data' => $found]);
        } catch (Throwable $e) {
            Response::json(['ok' => false, 'message' => $e->getMessage()], 500);
        }
    }
}
