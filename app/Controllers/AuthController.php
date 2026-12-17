<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Permissions;
use App\Core\Session;
use App\Core\View;
use App\Helpers\Response;
use App\Middleware\CsrfMiddleware;
use App\Core\Services;
use App\Repositories\UserRepository;
use App\Services\AuthService;
use App\Services\LoginThrottle;
use Throwable;

final class AuthController
{
    public function showLogin(): void
    {
        if (Session::user() !== null) {
            Response::redirect('/dashboard');
        }

        View::render('pages/login', [
            'title' => 'Masuk',
            'error' => Session::pull('error'),
            'info'  => Session::pull('info'),
            'old'   => Session::pull('old_username'),
        ], 'layouts/auth');
    }

    public function login(): void
    {
        CsrfMiddleware::verify();

        $username = trim((string) ($_POST['username'] ?? ''));
        $password = (string) ($_POST['password'] ?? '');

        try {
            $service = new AuthService(new UserRepository(Services::sheets()), new LoginThrottle());
            $result = $service->attempt($username, $password, $_SERVER['REMOTE_ADDR'] ?? '');
        } catch (Throwable $e) {
            error_log('Login gagal (sistem): ' . $e->getMessage());
            $msg = 'Tidak dapat menghubungi database. Periksa koneksi internet lalu coba lagi.';
            if (!empty($GLOBALS['config']['app']['debug'])) {
                $msg .= ' [' . $e->getMessage() . ']';
            }
            Session::flash('error', $msg);
            Session::flash('old_username', $username);
            Response::redirect('/login');
        }

        if (!$result['ok']) {
            Session::flash('error', $result['message']);
            Session::flash('old_username', $username);
            Response::redirect('/login');
        }

        Session::login($result['user']);
        Permissions::refresh($result['user']);
        Response::redirect('/dashboard');
    }

    public function logout(): void
    {
        CsrfMiddleware::verify();
        Session::logout();
        Session::flash('info', 'Anda sudah keluar.');
        Response::redirect('/login');
    }
}
