<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Services;
use App\Core\Session;
use App\Core\View;
use App\Helpers\Response;
use App\Middleware\CsrfMiddleware;
use App\Middleware\RoleMiddleware;
use App\Services\ExpenseService;
use App\Services\ValidationException;
use Throwable;

final class ExpenseController
{
    /** GET /expenses (owner) */
    public function index(): void
    {
        $user = RoleMiddleware::require(['owner']);

        $valid = fn (string $d) => preg_match('/^\d{4}-\d{2}-\d{2}$/', $d) && strtotime($d) !== false;
        $from = (string) ($_GET['from'] ?? '');
        $to = (string) ($_GET['to'] ?? '');
        $cat = (string) ($_GET['category'] ?? '');
        $f = [
            'from'     => $valid($from) ? $from : date('Y-m-01'),
            'to'       => $valid($to) ? $to : date('Y-m-d'),
            'category' => isset(ExpenseService::CATEGORIES[$cat]) ? $cat : '',
        ];
        if ($f['from'] > $f['to']) {
            [$f['from'], $f['to']] = [$f['to'], $f['from']];
        }

        try {
            $data = Services::expense()->listing($f);
            $editId = (string) ($_GET['edit'] ?? '');
            $editing = $editId !== '' ? Services::expense()->find($editId) : null;
        } catch (Throwable $e) {
            error_log('Pengeluaran (sistem): ' . $e->getMessage());
            Response::abort(503, 'Tidak dapat membaca data. Periksa koneksi internet lalu muat ulang halaman.');
        }

        $flash = Session::pullInput();
        View::render('pages/expenses', [
            'title'   => 'Pengeluaran',
            'user'    => $user,
            'filters' => $f,
            'list'    => $data,
            'editing' => $editing,
            'values'  => $flash['old'] !== [] ? $flash['old'] : ($editing ?? ['expense_date' => date('Y-m-d')]),
            'errors'  => $flash['errors'],
            'once'    => Session::issueOnce(),
        ]);
    }

    /** POST /expenses/save (owner) */
    public function save(): void
    {
        CsrfMiddleware::verify();
        $user = RoleMiddleware::require(['owner']);

        $id = trim((string) ($_POST['expense_id'] ?? ''));
        $input = [];
        foreach (['expense_date', 'expense_category', 'description', 'amount'] as $k) {
            $input[$k] = (string) ($_POST[$k] ?? '');
        }
        $back = $id === '' ? '/expenses' : '/expenses?edit=' . rawurlencode($id);

        if (!Session::consumeOnce((string) ($_POST['once'] ?? ''))) {
            Session::flash('error', 'Formulir ini sudah dikirim atau kedaluwarsa. Periksa daftar pengeluaran sebelum mengulang.');
            Response::redirect('/expenses');
        }

        try {
            Services::expense()->save($id === '' ? null : $id, $input, $user['user_id']);
            Session::flash('success', $id === '' ? 'Pengeluaran dicatat.' : 'Pengeluaran diperbarui.');
            Response::redirect('/expenses');
        } catch (ValidationException $e) {
            Session::flashInput($input + ['expense_id' => $id], $e->errors);
            if (isset($e->errors['_'])) {
                Session::flash('error', $e->errors['_']);
            }
            Response::redirect($back);
        } catch (Throwable $e) {
            error_log('Simpan pengeluaran gagal: ' . $e->getMessage());
            Session::flashInput($input + ['expense_id' => $id], []);
            Session::flash('error', 'Gagal menyimpan. Periksa daftar pengeluaran untuk memastikan apakah sudah tercatat sebelum mengulang.');
            Response::redirect('/expenses');
        }
    }
}
