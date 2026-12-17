<?php

declare(strict_types=1);

namespace App\Middleware;

use App\Core\Permissions;
use App\Core\Session;
use App\Helpers\Request;
use App\Helpers\Response;
use App\Core\Services;
use App\Repositories\UserRepository;
use Throwable;

/**
 * Memastikan pengguna sudah login. Dipanggil di awal setiap aksi yang dilindungi.
 */
final class AuthMiddleware
{
    /** Akun diperiksa ulang ke database tiap 10 menit (mis. jika dinonaktifkan owner). */
    private const REVALIDATE_SECONDS = 600;

    public static function require(): array
    {
        $user = Session::user();

        if ($user === null) {
            if (Request::wantsJson()) {
                Response::json(['ok' => false, 'message' => 'Sesi berakhir. Silakan masuk kembali.'], 401);
            }
            Response::redirect('/login');
        }

        if (time() - (int) ($_SESSION['checked_at'] ?? 0) > self::REVALIDATE_SECONDS) {
            try {
                $fresh = (new UserRepository(Services::sheets()))->findById($user['user_id']);
                if ($fresh === null || !UserRepository::isActive($fresh)) {
                    Session::logout();
                    Session::flash('error', 'Akun Anda tidak aktif. Hubungi pemilik toko.');
                    if (Request::wantsJson()) {
                        Response::json(['ok' => false, 'message' => 'Akun tidak aktif.'], 401);
                    }
                    Response::redirect('/login');
                }
                Session::refreshUser($fresh);
                Permissions::refresh(Session::user());
            } catch (Throwable $e) {
                // Gangguan sementara ke Google Sheets: jangan paksa logout, coba lagi nanti.
                error_log('Revalidasi akun gagal: ' . $e->getMessage());
            }
        }

        return Session::user();
    }
}
