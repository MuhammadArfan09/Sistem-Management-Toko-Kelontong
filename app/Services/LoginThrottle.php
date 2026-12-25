<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\RedisConnection;

/**
 * Pembatas percobaan login (anti tebak password).
 * Maks 5 kegagalan per 15 menit untuk kombinasi username + alamat IP.
 * Disimpan sebagai file kecil di storage/ratelimit (satu server, memakai flock).
 */
class LoginThrottle
{
    private const MAX_ATTEMPTS = 5;
    private const WINDOW = 900;

    private string $dir;

    public function __construct(?string $dir = null)
    {
        $this->dir = $dir ?? dirname(__DIR__, 2) . '/storage/ratelimit';
    }

    /** Sisa detik terkunci, 0 jika boleh mencoba. */
    public function lockedFor(string $key): int
    {
        if (RedisConnection::isConfigured()) {
            return $this->redisLockedFor($key);
        }
        $attempts = $this->read($key);
        if (count($attempts) < self::MAX_ATTEMPTS) {
            return 0;
        }
        $oldestCounted = $attempts[count($attempts) - self::MAX_ATTEMPTS];
        return max(0, $oldestCounted + self::WINDOW - time());
    }

    public function hit(string $key): void
    {

        if (RedisConnection::isConfigured()) {
                $this->redisHit($key);
                return;
            }
        $this->ensureDir();
        $fh = fopen($this->path($key), 'c+');
        if ($fh === false) {
            return;
        }
        flock($fh, LOCK_EX);
        $raw = stream_get_contents($fh);
        $attempts = $this->filter(json_decode($raw ?: '[]', true) ?: []);
        $attempts[] = time();
        ftruncate($fh, 0);
        rewind($fh);
        fwrite($fh, json_encode($attempts));
        fflush($fh);
        flock($fh, LOCK_UN);
        fclose($fh);
    }

    public function clear(string $key): void
    {
        if (RedisConnection::isConfigured()) {
            RedisConnection::client()->del($this->redisKey($key));
            return;
        }
        $file = $this->path($key);
        if (is_file($file)) {
            @unlink($file);
        }
    }

    /** @return int[] */
    private function read(string $key): array
    {
        $file = $this->path($key);
        if (!is_file($file)) {
            return [];
        }
        return $this->filter(json_decode((string) @file_get_contents($file), true) ?: []);
    }

    /** @return int[] hanya percobaan yang masih dalam jendela waktu, terurut naik */
    private function filter(array $attempts): array
    {
        $min = time() - self::WINDOW;
        $attempts = array_values(array_filter(array_map('intval', $attempts), fn ($t) => $t > $min));
        sort($attempts);
        return $attempts;
    }

    private function path(string $key): string
    {
        return $this->dir . '/' . hash('sha256', $key) . '.json';
    }

    private function ensureDir(): void
    {
        if (!is_dir($this->dir)) {
            @mkdir($this->dir, 0775, true);
        }
    }

    private function redisKey(string $key): string
    {
        return RedisConnection::prefix()
            . 'login-throttle:'
            . hash('sha256', $key);
    }

    private function redisHit(string $key): void
    {
        $script = "
            local now = tonumber(ARGV[1])
            local window = tonumber(ARGV[2])
            local member = ARGV[3]

            redis.call(
                'ZREMRANGEBYSCORE',
                KEYS[1],
                '-inf',
                now - window
            )

            redis.call('ZADD', KEYS[1], now, member)
            redis.call('EXPIRE', KEYS[1], window + 1)

            return redis.call('ZCARD', KEYS[1])
        ";

        $now = time();
        $member = $now . ':' . bin2hex(random_bytes(8));

        RedisConnection::client()->eval(
            $script,
            1,
            $this->redisKey($key),
            $now,
            self::WINDOW,
            $member
        );
    }

    private function redisLockedFor(string $key): int
    {
        $script = "
            local now = tonumber(ARGV[1])
            local window = tonumber(ARGV[2])
            local maxAttempts = tonumber(ARGV[3])

            redis.call(
                'ZREMRANGEBYSCORE',
                KEYS[1],
                '-inf',
                now - window
            )

            local count = redis.call('ZCARD', KEYS[1])

            if count < maxAttempts then
                return 0
            end

            local recent = redis.call(
                'ZREVRANGE',
                KEYS[1],
                0,
                maxAttempts - 1,
                'WITHSCORES'
            )

            local oldest = tonumber(recent[maxAttempts * 2])

            if not oldest then
                return 0
            end

            return math.max(0, oldest + window - now)
        ";

        $result = RedisConnection::client()->eval(
            $script,
            1,
            $this->redisKey($key),
            time(),
            self::WINDOW,
            self::MAX_ATTEMPTS
        );

        return max(0, (int) $result);
    }

}
