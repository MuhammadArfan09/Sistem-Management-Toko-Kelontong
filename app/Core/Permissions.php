<?php

declare(strict_types=1);

namespace App\Core;

use App\Repositories\SettingsRepository;
use Throwable;

/**
 * Izin tambahan untuk kasir. Disimpan di sheet Settings (kunci
 * `cashier_receivable_access` = TRUE/FALSE) dan di-cache di sesi; diperbarui saat login
 * dan tiap pemeriksaan ulang akun (10 menit). Owner selalu diizinkan.
 */
final class Permissions
{
    public const SETTING_KEY = 'cashier_receivable_access';

    /** Boleh membuka menu Piutang dan mencatat pembayaran bon. */
    public static function canManageReceivables(array $user): bool
    {
        return $user['role'] === 'owner' || !empty($_SESSION['perms']['receivables']);
    }

    /** Membaca Settings lalu menyimpan izin ke sesi. Gagal baca => izin dicabut (aman). */
    public static function refresh(array $user): void
    {
        if ($user['role'] === 'owner') {
            $_SESSION['perms'] = ['receivables' => true];
            return;
        }
        try {
            $v = (new SettingsRepository(Services::sheets()))->all()[self::SETTING_KEY] ?? '';
            $_SESSION['perms'] = ['receivables' => in_array(strtoupper(trim($v)), ['TRUE', '1', 'YA'], true)];
        } catch (Throwable $e) {
            error_log('Gagal membaca izin kasir: ' . $e->getMessage());
            $_SESSION['perms'] = ['receivables' => false];
        }
    }
}
