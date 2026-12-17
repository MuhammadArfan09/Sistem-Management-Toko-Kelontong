<?php

declare(strict_types=1);

namespace App\Helpers;

use App\Core\View;

final class Response
{
    public static function json(array $payload, int $status = 200): never
    {
        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        exit;
    }

    /** 303 supaya browser selalu lanjut dengan GET setelah POST. */
    public static function redirect(string $to): never
    {
        header('Location: ' . $to, true, 303);
        exit;
    }

    /** Menghentikan permintaan dengan halaman error (HTML) atau JSON untuk rute /api/. */
    public static function abort(int $status, string $message): never
    {
        if (Request::wantsJson()) {
            self::json(['ok' => false, 'message' => $message], $status);
        }
        http_response_code($status);
        View::render('pages/error', [
            'title'   => 'Kesalahan ' . $status,
            'status'  => $status,
            'message' => $message,
        ]);
        exit;
    }
}
