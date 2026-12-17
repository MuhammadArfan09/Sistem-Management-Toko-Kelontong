<?php

declare(strict_types=1);

/**
 * Fungsi bantu untuk skrip CLI (prompt input, pembuatan AuthService).
 */

use App\Repositories\SheetsRepository;
use App\Repositories\UserRepository;
use App\Services\AuthService;
use App\Services\LoginThrottle;

if (PHP_SAPI !== 'cli') {
    exit('Skrip ini hanya untuk terminal.');
}

function makeAuthService(): AuthService
{
    return new AuthService(new UserRepository(new SheetsRepository()), new LoginThrottle());
}

function prompt(string $label, bool $hidden = false): string
{
    echo $label;
    $canHide = $hidden && stripos(PHP_OS, 'WIN') !== 0;
    if ($canHide) {
        system('stty -echo');
    }
    $line = (string) fgets(STDIN);
    if ($canHide) {
        system('stty echo');
        echo "\n";
    }
    return $hidden ? rtrim($line, "\r\n") : trim($line);
}

/** Alur interaktif membuat akun dengan role tertentu. */
function runCreateUser(string $role): void
{
    $label = $role === 'owner' ? 'OWNER (pemilik toko)' : 'KASIR';
    echo "== Buat akun {$label} ==\n";

    $fullName = prompt('Nama lengkap : ');
    $username = prompt('Username     : ');
    $password = prompt('Password     : ', true);
    $confirm  = prompt('Ulangi password: ', true);

    if ($password !== $confirm) {
        fwrite(STDERR, "\nGAGAL: konfirmasi password tidak sama.\n");
        exit(1);
    }

    try {
        $id = makeAuthService()->createUser($fullName, $username, $password, $role);
        echo "\nBerhasil. Akun dibuat dengan ID {$id}.\nSilakan login di aplikasi.\n";
    } catch (InvalidArgumentException $e) {
        fwrite(STDERR, "\nGAGAL: " . $e->getMessage() . "\n");
        exit(1);
    } catch (Throwable $e) {
        fwrite(STDERR, "\nGAGAL (sistem): " . $e->getMessage() . "\n");
        exit(1);
    }
}
