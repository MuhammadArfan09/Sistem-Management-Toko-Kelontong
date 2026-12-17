<?php

declare(strict_types=1);

use App\Core\Env;

return [
    'app' => [
        'name'     => Env::get('GOOGLE_APPLICATION_NAME', 'Toko Sembako'),
        'env'      => Env::get('APP_ENV', 'production'),
        'debug'    => Env::bool('APP_DEBUG', false),
        'url'      => Env::get('APP_URL', 'http://localhost:8000'),
        'timezone' => 'Asia/Jakarta',
        'currency' => 'IDR',
    ],
];
