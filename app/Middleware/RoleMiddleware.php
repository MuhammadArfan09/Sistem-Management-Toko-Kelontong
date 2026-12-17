<?php

declare(strict_types=1);

namespace App\Middleware;

use App\Helpers\Response;

/**
 * Membatasi akses berdasarkan role. Selalu dicek di backend, bukan hanya
 * menyembunyikan menu.
 */
final class RoleMiddleware
{
    /** @param string[] $roles contoh: ['owner'] atau ['owner', 'cashier'] */
    public static function require(array $roles): array
    {
        $user = AuthMiddleware::require();

        if (!in_array($user['role'], $roles, true)) {
            Response::abort(403, 'Anda tidak memiliki izin untuk membuka halaman ini.');
        }
        return $user;
    }
}
