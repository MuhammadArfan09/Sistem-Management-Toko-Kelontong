<?php

declare(strict_types=1);

namespace App\Core;

/**
 * Pengelolaan PHP Session: cookie aman, timeout, login/logout, flash message.
 */
final class Session
{
    private const IDLE_TIMEOUT = 7200;      // 2 jam tanpa aktivitas
    private const ABSOLUTE_TIMEOUT = 43200; // 12 jam sejak login

    public static function start(): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            return;
        }

        $appEnv = strtolower((string) Env::get('APP_ENV', 'local'));

        $isHttps = !empty($_SERVER['HTTPS'])
            && strtolower((string) $_SERVER['HTTPS']) !== 'off';

        $https = $isHttps || $appEnv === 'production';

        ini_set('session.use_strict_mode', '1');
        ini_set('session.use_only_cookies', '1');
        session_name('toko_sid');
        session_set_cookie_params([
            'lifetime' => 0,
            'path'     => '/',
            'secure'   => $https,
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
        if (RedisConnection::isConfigured()) {
            $handler = new RedisSessionHandler(
                RedisConnection::client(),
                RedisConnection::prefix() . 'session:',
                self::ABSOLUTE_TIMEOUT
            );

            session_set_save_handler($handler, true);
        }
        session_start();

        if (isset($_SESSION['user'])) {
            $now = time();
            $idle = $now - (int) ($_SESSION['last_activity'] ?? $now);
            $age = $now - (int) ($_SESSION['login_at'] ?? $now);

            if ($idle > self::IDLE_TIMEOUT || $age > self::ABSOLUTE_TIMEOUT) {
                self::logout();
                self::flash('error', 'Sesi berakhir. Silakan masuk kembali.');
                return;
            }
            $_SESSION['last_activity'] = $now;
        }
    }

    /** Menyimpan identitas pengguna ke sesi dan mengganti session ID (anti session fixation). */
    public static function login(array $userRow): void
    {
        session_regenerate_id(true);
        $_SESSION = [];
        $_SESSION['user'] = [
            'user_id'   => (string) $userRow['user_id'],
            'full_name' => (string) $userRow['full_name'],
            'username'  => (string) $userRow['username'],
            'role'      => (string) $userRow['role'],
        ];
        $_SESSION['login_at'] = $_SESSION['last_activity'] = $_SESSION['checked_at'] = time();
    }

    /** Menyegarkan data pengguna di sesi setelah diperiksa ulang ke database. */
    public static function refreshUser(array $userRow): void
    {
        $_SESSION['user'] = [
            'user_id'   => (string) $userRow['user_id'],
            'full_name' => (string) $userRow['full_name'],
            'username'  => (string) $userRow['username'],
            'role'      => (string) $userRow['role'],
        ];
        $_SESSION['checked_at'] = time();
    }

    /** Menghapus sesi lama sepenuhnya lalu membuka sesi kosong yang baru. */
    public static function logout(): void
    {
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $p = session_get_cookie_params();
            setcookie(session_name(), '', [
                'expires'  => time() - 42000,
                'path'     => $p['path'],
                'secure'   => $p['secure'],
                'httponly' => $p['httponly'],
                'samesite' => $p['samesite'] ?: 'Lax',
            ]);
        }
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_destroy();
        }
        session_start();
        session_regenerate_id(true);
    }

    public static function user(): ?array
    {
        return $_SESSION['user'] ?? null;
    }

    public static function flash(string $key, string $message): void
    {
        $_SESSION['_flash'][$key] = $message;
    }

    /** Menyimpan isian form + daftar error agar form bisa ditampilkan ulang. */
    public static function flashInput(array $old, array $errors): void
    {
        $_SESSION['_input'] = ['old' => $old, 'errors' => $errors];
    }

    /** @return array{old:array, errors:array} */
    public static function pullInput(): array
    {
        $data = $_SESSION['_input'] ?? ['old' => [], 'errors' => []];
        unset($_SESSION['_input']);
        return $data;
    }

    /** Token sekali pakai untuk form penting: mencegah kirim ulang (refresh/klik ganda). */
    public static function issueOnce(): string
    {
        $t = bin2hex(random_bytes(16));
        $_SESSION['_once'][$t] = time();
        $_SESSION['_once'] = array_slice($_SESSION['_once'], -30, null, true);
        return $t;
    }

    /** true hanya satu kali untuk token yang sah. */
    public static function consumeOnce(string $token): bool
    {
        if ($token === '' || !isset($_SESSION['_once'][$token])) {
            return false;
        }
        unset($_SESSION['_once'][$token]);
        return true;
    }

    public static function pull(string $key): ?string
    {
        $value = $_SESSION['_flash'][$key] ?? null;
        unset($_SESSION['_flash'][$key]);
        return $value;
    }
}
