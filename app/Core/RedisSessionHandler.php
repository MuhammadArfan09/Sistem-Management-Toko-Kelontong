<?php

declare(strict_types=1);

namespace App\Core;

use Predis\Client;
use RuntimeException;

final class RedisSessionHandler implements
    \SessionHandlerInterface,
    \SessionUpdateTimestampHandlerInterface
{
    private ?string $lockedSessionId = null;
    private ?string $lockToken = null;

    public function __construct(
        private readonly Client $redis,
        private readonly string $keyPrefix,
        private readonly int $ttl = 43200,
        private readonly int $lockWaitSeconds = 10,
        private readonly int $lockTtlSeconds = 360,
    ) {}

    public function open(string $path, string $name): bool
    {
        return true;
    }

    public function close(): bool
    {
        $this->releaseLock();
        return true;
    }

    public function read(string $id): string|false
    {
        $this->acquireLock($id);

        $data = $this->redis->get($this->sessionKey($id));

        return $data === null ? '' : (string) $data;
    }

    public function write(string $id, string $data): bool
    {
        if ($this->lockedSessionId !== $id) {
            $this->acquireLock($id);
        }

        try {
            $this->redis->setex($this->sessionKey($id), $this->ttl, $data);
            return true;
        } finally {
            $this->releaseLock($id);
        }
    }

    public function destroy(string $id): bool
    {
        try {
            $this->redis->del($this->sessionKey($id));
            return true;
        } finally {
            $this->releaseLock($id);
        }
    }

    public function gc(int $max_lifetime): int|false
    {
        // Redis menghapus session otomatis menggunakan TTL.
        return 0;
    }

    public function validateId(string $id): bool
    {
        return (bool) $this->redis->exists($this->sessionKey($id));
    }

    public function updateTimestamp(string $id, string $data): bool
    {
        if ($this->lockedSessionId !== $id) {
            $this->acquireLock($id);
        }

        return (bool) $this->redis->expire(
            $this->sessionKey($id),
            $this->ttl
        );
    }

    private function acquireLock(string $id): void
    {
        if ($this->lockedSessionId === $id && $this->lockToken !== null) {
            return;
        }

        $this->releaseLock();

        $token = bin2hex(random_bytes(16));
        $key = $this->lockKey($id);
        $deadline = microtime(true) + $this->lockWaitSeconds;

        do {
            $result = $this->redis->set(
                $key,
                $token,
                'EX',
                $this->lockTtlSeconds,
                'NX'
            );

            if ((string) $result === 'OK') {
                $this->lockedSessionId = $id;
                $this->lockToken = $token;
                return;
            }

            usleep(50_000);
        } while (microtime(true) < $deadline);

        throw new RuntimeException(
            'Tidak dapat memperoleh kunci session Redis. Coba lagi.'
        );
    }

    private function releaseLock(?string $id = null): void
    {
        if ($this->lockedSessionId === null || $this->lockToken === null) {
            return;
        }

        if ($id !== null && $id !== $this->lockedSessionId) {
            return;
        }

        $script = "
            if redis.call('get', KEYS[1]) == ARGV[1] then
                return redis.call('del', KEYS[1])
            else
                return 0
            end
        ";

        $this->redis->eval(
            $script,
            1,
            $this->lockKey($this->lockedSessionId),
            $this->lockToken
        );

        $this->lockedSessionId = null;
        $this->lockToken = null;
    }

    private function sessionKey(string $id): string
    {
        return $this->keyPrefix . $id;
    }

    private function lockKey(string $id): string
    {
        return $this->keyPrefix . 'lock:' . $id;
    }
}
