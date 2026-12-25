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
        if (RedisConnection::isConfigured()) {
            return self::runWithRedis($fn, $timeoutSeconds);
        }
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

    private static function runWithRedis(
        callable $fn,
        int $timeoutSeconds
    ): mixed {
        $redis = RedisConnection::client();
        $key = RedisConnection::prefix() . 'transaction:lock:data';
        $token = bin2hex(random_bytes(16));


        $lockTtl = 360;
        $deadline = microtime(true) + $timeoutSeconds;

        do {
            $result = $redis->set(
                $key,
                $token,
                'EX',
                $lockTtl,
                'NX'
            );

            if ((string) $result === 'OK') {
                try {
                    return $fn();
                } finally {
                    self::releaseRedisLock($redis, $key, $token);
                }
            }

            if (microtime(true) >= $deadline) {
                break;
            }

            usleep(100_000);
        } while (true);

        throw new RuntimeException(
            'Sistem sedang sibuk memproses transaksi. Coba lagi sebentar.'
        );
    }

    private static function releaseRedisLock(
        \Predis\Client $redis,
        string $key,
        string $token
    ): void {
        $script = "
            if redis.call('GET', KEYS[1]) == ARGV[1] then
                return redis.call('DEL', KEYS[1])
            end

            return 0
        ";

        try {
            $redis->eval($script, 1, $key, $token);
        } catch (\Throwable $e) {
            // Lock akan kedaluwarsa otomatis setelah TTL.
            error_log('Redis lock release failed: ' . $e->getMessage());
        }
    }

}
