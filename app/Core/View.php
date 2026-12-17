<?php

declare(strict_types=1);

namespace App\Core;

/**
 * Merender halaman di dalam layout. Memisahkan HTML dari logika bisnis.
 */
final class View
{
    public static function render(string $page, array $data = [], string $layout = 'layouts/app'): void
    {
        $base = dirname(__DIR__, 2) . '/resources/views/';

        extract($data, EXTR_SKIP);

        ob_start();
        require $base . $page . '.php';
        $content = ob_get_clean();

        require $base . $layout . '.php';
    }

    /** Escape output HTML. */
    public static function e(?string $value): string
    {
        return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }
}
