<?php

declare(strict_types=1);

/**
 * Membuat akun kasir:  php scripts/create_cashier.php
 * (Nanti diganti menu Kelola Pengguna di aplikasi.)
 */

require dirname(__DIR__) . '/bootstrap/app.php';
require __DIR__ . '/lib.php';

runCreateUser('cashier');
