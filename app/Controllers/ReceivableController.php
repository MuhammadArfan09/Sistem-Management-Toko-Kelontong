<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Permissions;
use App\Core\Services;
use App\Core\Session;
use App\Core\View;
use App\Helpers\Response;
use App\Middleware\AuthMiddleware;
use App\Middleware\CsrfMiddleware;
use App\Services\ValidationException;
use Throwable;

/**
 * Piutang (bon). Owner selalu boleh; kasir hanya jika diizinkan lewat Settings (cashier_receivable_access).
 */
final class ReceivableController
{
    private function guard(): array
    {
        $user = AuthMiddleware::require();
        if (!Permissions::canManageReceivables($user)) {
            Response::abort(403, 'Anda tidak memiliki izin membuka menu Piutang.');
        }
        return $user;
    }

    /** GET /receivables */
    public function index(): void
    {
        $user = $this->guard();
        $allowed = ['open', 'unpaid', 'partial', 'overdue', 'paid', 'all'];
        $status = in_array($_GET['status'] ?? '', $allowed, true) ? $_GET['status'] : 'open';
        $q = trim((string) ($_GET['q'] ?? ''));

        try {
            $data = Services::receivable()->listing(['status' => $status, 'q' => $q]);
        } catch (Throwable $e) {
            $this->systemError($e);
        }

        View::render('pages/receivables', [
            'title'  => 'Piutang',
            'user'   => $user,
            'status' => $status,
            'q'      => $q,
            'rows'   => $data['items'],
            'sum'    => $data['summary'],
        ]);
    }

    /** GET /receivables/view?id= */
    public function show(): void
    {
        $user = $this->guard();
        try {
            $d = Services::receivable()->detail((string) ($_GET['id'] ?? ''));
        } catch (Throwable $e) {
            $this->systemError($e);
        }
        if ($d === null) {
            Response::abort(404, 'Piutang tidak ditemukan.');
        }
        $flash = Session::pullInput();
        View::render('pages/receivable-detail', $d + [
            'title'  => 'Piutang ' . $d['sale']['invoice_number'],
            'user'   => $user,
            'values' => $flash['old'],
            'errors' => $flash['errors'],
            'payKey' => bin2hex(random_bytes(16)),
        ]);
    }

    /** POST /receivables/pay */
    public function pay(): void
    {
        CsrfMiddleware::verify();
        $user = $this->guard();

        $id = (string) ($_POST['receivable_id'] ?? '');
        $back = '/receivables/view?id=' . rawurlencode($id);
        $old = [
            'amount' => (string) ($_POST['amount'] ?? ''), 'method' => (string) ($_POST['method'] ?? ''),
            'notes' => (string) ($_POST['notes'] ?? ''),
        ];

        try {
            $r = Services::receivable()->pay($id, $old['amount'], $old['method'], $old['notes'],
                (string) ($_POST['idempotency_key'] ?? ''), $user);
            Session::flash('success', $r['duplicate']
                ? 'Pembayaran ini sudah tercatat sebelumnya.'
                : ($r['outstanding'] === 0 ? 'Pembayaran dicatat. Bon LUNAS.' : 'Pembayaran dicatat.'));
        } catch (ValidationException $e) {
            Session::flashInput($old, $e->errors);
            Session::flash('error', $e->errors['_'] ?? 'Pembayaran belum bisa dicatat. Periksa isian.');
        } catch (Throwable $e) {
            error_log('Bayar bon gagal: ' . $e->getMessage());
            Session::flashInput($old, []);
            Session::flash('error', 'Gagal mencatat pembayaran karena gangguan. Periksa riwayat pembayaran di bawah sebelum mencoba lagi.');
        }
        Response::redirect($back);
    }

    private function systemError(Throwable $e): never
    {
        error_log('Piutang (sistem): ' . $e->getMessage());
        Response::abort(503, 'Tidak dapat membaca data. Periksa koneksi internet lalu muat ulang halaman.');
    }
}
