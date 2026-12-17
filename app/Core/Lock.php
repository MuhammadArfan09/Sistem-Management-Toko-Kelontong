<?php

declare(strict_types=1);

namespace App\Core;

use RuntimeException;

/**
 * Kunci file bersama (flock) agar dua permintaan tidak menulis data yang sama
 * pada saat yang sama (mis. SKU ganda). Hanya berlaku untuk satu server;
 * bukan kunci global jika aplikasi berjalan di beberapa server.
 */
final class Lock
{
    public static function run(callable $fn, int $timeoutSeconds = 10, ?string $dir = null): mixed
    {
        $dir ??= dirname(__DIR__, 2) . '/storage/locks';
        if (!is_dir($dir) && !@mkdir($dir, 0775, true) && !is_dir($dir)) {
            throw new RuntimeException('Folder storage/locks tidak dapat dibuat. Periksa izin folder storage.');
        }

        $fh = fopen($dir . '/data.lock', 'c');
        if ($fh === false) {
            throw new RuntimeException('Tidak dapat membuka file kunci.');
        }

        $deadline = microtime(true) + $timeoutSeconds;
        while (!flock($fh, LOCK_EX | LOCK_NB)) {
            if (microtime(true) >= $deadline) {
                fclose($fh);
                throw new RuntimeException('Sistem sedang sibuk memproses data lain. Coba lagi sebentar.');
            }
            usleep(100_000);
        }

        try {
            return $fn();
        } finally {
            flock($fh, LOCK_UN);
            fclose($fh);
        }
    }
}
