<?php

declare(strict_types=1);

namespace App\Core;

use Predis\Client;
use RuntimeException;

final class RedisConnection
{
    private static ?Client $client = null;

    public static function isConfigured(): bool
    {
        $url = Env::get('REDIS_URL');

        return $url !== null && trim($url) !== '';
    }

    public static function client(): Client
    {
        if (self::$client !== null) {
            return self::$client;
        }

        $url = Env::get('REDIS_URL');

        if ($url === null || trim($url) === '') {
            throw new RuntimeException(
                'REDIS_URL belum dikonfigurasi.'
            );
        }

        self::$client = new Client($url);

        return self::$client;
    }

    public static function prefix(): string
    {
        $prefix = Env::get('REDIS_PREFIX', 'tokofanfin:') ?? 'tokofanfin:';
        $prefix = trim($prefix);

        return $prefix === ''
            ? 'tokofanfin:'
            : rtrim($prefix, ':') . ':';
    }
}
