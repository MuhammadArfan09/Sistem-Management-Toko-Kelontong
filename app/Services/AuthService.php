<?php

declare(strict_types=1);

namespace App\Services;

use App\Helpers\IdGenerator;
use App\Repositories\UserRepository;
use InvalidArgumentException;

/**
 * Logika bisnis autentikasi. Tidak menyentuh session/HTML agar mudah diuji.
 */
class AuthService
{
    public function __construct(
        private UserRepository $users,
        private LoginThrottle $throttle
    ) {
    }

    /**
     * @return array{ok:bool, message?:string, user?:array}
     */
    public function attempt(string $username, string $password, string $ip): array
    {
        $username = strtolower(trim($username));
        $generic = 'Username atau password salah.';

        if ($username === '' || $password === '') {
            return ['ok' => false, 'message' => 'Username dan password wajib diisi.'];
        }

        $key = $username . '|' . $ip;
        $wait = $this->throttle->lockedFor($key);
        if ($wait > 0) {
            $minutes = (int) ceil($wait / 60);
            return ['ok' => false, 'message' => "Terlalu banyak percobaan gagal. Coba lagi dalam {$minutes} menit."];
        }

        $user = $this->users->findByUsername($username);

        // Selalu jalankan password_verify agar waktu respons tidak membocorkan
        // apakah username ada atau tidak.
        $hash = $user['password_hash'] ?? password_hash(bin2hex(random_bytes(8)), PASSWORD_DEFAULT);
        $valid = password_verify($password, $hash);

        if ($user === null || !$valid || !UserRepository::isActive($user)) {
            $this->throttle->hit($key);
            return ['ok' => false, 'message' => $generic];
        }

        $this->throttle->clear($key);

        $changes = ['last_login_at' => date('Y-m-d H:i:s')];
        if (password_needs_rehash($hash, PASSWORD_DEFAULT)) {
            $changes['password_hash'] = password_hash($password, PASSWORD_DEFAULT);
        }
        $this->users->update((int) $user['_row'], $changes);

        return ['ok' => true, 'user' => $user];
    }

    /**
     * Membuat akun. Role owner hanya boleh jika belum ada owner aktif.
     * @return string user_id baru
     * @throws InvalidArgumentException pesan siap tampil ke pengguna
     */
    public function createUser(string $fullName, string $username, string $password, string $role): string
    {
        $fullName = trim($fullName);
        $username = strtolower(trim($username));

        if (!in_array($role, ['owner', 'cashier'], true)) {
            throw new InvalidArgumentException('Role tidak valid.');
        }
        if ($fullName === '' || mb_strlen($fullName) > 100) {
            throw new InvalidArgumentException('Nama lengkap wajib diisi (maks. 100 karakter).');
        }
        if (!preg_match('/^[a-z0-9._-]{3,30}$/', $username)) {
            throw new InvalidArgumentException('Username 3-30 karakter: huruf kecil, angka, titik, garis bawah, atau strip.');
        }
        if (strlen($password) < 8) {
            throw new InvalidArgumentException('Password minimal 8 karakter.');
        }
        if (strlen($password) > 72) {
            throw new InvalidArgumentException('Password maksimal 72 karakter.');
        }
        if ($this->users->findByUsername($username) !== null) {
            throw new InvalidArgumentException('Username sudah dipakai.');
        }
        if ($role === 'owner' && $this->users->hasActiveOwner()) {
            throw new InvalidArgumentException('Akun owner sudah ada. Owner tidak dapat dibuat lewat skrip ini lagi.');
        }

        $now = date('Y-m-d H:i:s');
        $id = IdGenerator::make('USR');
        $this->users->create([
            'user_id'       => $id,
            'full_name'     => $fullName,
            'username'      => $username,
            'password_hash' => password_hash($password, PASSWORD_DEFAULT),
            'role'          => $role,
            'is_active'     => 'TRUE',
            'created_at'    => $now,
            'updated_at'    => $now,
            'last_login_at' => '',
        ]);
        return $id;
    }
}
