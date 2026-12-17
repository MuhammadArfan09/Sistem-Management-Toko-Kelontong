<?php

declare(strict_types=1);

/**
 * Membuat akun owner pertama:  php scripts/create_owner.php
 * Ditolak jika sudah ada owner aktif.
 */

require dirname(__DIR__) . '/bootstrap/app.php';
require __DIR__ . '/lib.php';

runCreateUser('owner');
