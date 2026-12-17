<?php

declare(strict_types=1);

use App\Core\Env;

$root = dirname(__DIR__);

$autoload = $root . '/vendor/autoload.php';
if (!is_file($autoload)) {
    http_response_code(500);
    exit("Folder vendor belum ada. Jalankan: composer install\n");
}
require $autoload;

Env::load($root . '/.env');

$config = require $root . '/app/Config/config.php';

date_default_timezone_set($config['app']['timezone']);

if ($config['app']['debug']) {
    ini_set('display_errors', '1');
    error_reporting(E_ALL);
} else {
    ini_set('display_errors', '0');
}
ini_set('log_errors', '1');
ini_set('error_log', $root . '/storage/logs/php-error.log');

return $config;
