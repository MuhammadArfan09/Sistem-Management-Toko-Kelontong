<?php

declare(strict_types=1);

namespace App\Middleware;

use App\Helpers\Response;

/**
 * Proteksi CSRF: token acak per sesi, dikirim lewat field form `_csrf`
 * atau header `X-CSRF-Token` (untuk fetch).
 */
final class CsrfMiddleware
{
    public static function token(): string
    {
        if (empty($_SESSION['_csrf'])) {
            $_SESSION['_csrf'] = bin2hex(random_bytes(32));
        }
        return $_SESSION['_csrf'];
    }

    /** Input hidden siap pakai untuk form. */
    public static function field(): string
    {
        return '<input type="hidden" name="_csrf" value="' . htmlspecialchars(self::token(), ENT_QUOTES) . '">';
    }

    /** Wajib dipanggil di awal setiap aksi yang mengubah data (POST). */
    public static function verify(): void
    {
        $sent = $_POST['_csrf'] ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');
        $known = $_SESSION['_csrf'] ?? '';

        if (!is_string($sent) || $known === '' || !hash_equals($known, $sent)) {
            Response::abort(419, 'Sesi formulir tidak valid atau sudah kedaluwarsa. Muat ulang halaman lalu coba lagi.');
        }
    }
}
