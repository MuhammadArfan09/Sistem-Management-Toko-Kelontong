<?php

declare(strict_types=1);

namespace App\Helpers;

final class Request
{
    public static function wantsJson(): bool
    {
        $path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
        return str_starts_with($path, '/api/');
    }
}
