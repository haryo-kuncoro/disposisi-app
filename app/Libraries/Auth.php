<?php

namespace App\Libraries;

use Config\Database;

/**
 * Otentikasi berbasis session. Data user dimuat ulang dari DB pada tiap request
 * sehingga penonaktifan akun / perubahan role langsung berlaku.
 */
class Auth
{
    public const ROLES = [
        'superadmin' => 'Super Admin',
        'admin'      => 'Admin',
        'operator'   => 'Operator',
        'pejabat'    => 'Pejabat',
    ];

    private static ?array $user = null;
    private static bool $loaded = false;

    public static function user(): ?array
    {
        if (self::$loaded) {
            return self::$user;
        }
        self::$loaded = true;
        $id = (int) session()->get('uid');
        if ($id <= 0) {
            return null;
        }
        try {
            $row = Database::connect()->table('users')
                ->where('id', $id)->where('deleted_at', null)->where('is_active', 1)
                ->get()->getRowArray();
        } catch (\Throwable $e) {
            $row = null;
        }
        if (! $row) {
            session()->remove('uid');
            return null;
        }
        unset($row['password']);
        return self::$user = $row;
    }

    public static function id(): ?int
    {
        return self::user() ? (int) self::user()['id'] : null;
    }

    public static function role(): ?string
    {
        return self::user()['role'] ?? null;
    }

    public static function is(string ...$roles): bool
    {
        return in_array(self::role(), $roles, true);
    }

    /** Admin tingkat tinggi: superadmin atau admin. */
    public static function isAdmin(): bool
    {
        return self::is('superadmin', 'admin');
    }

    public static function login(array $row): void
    {
        $session = session();
        $session->regenerate(true); // cegah session fixation
        $session->set('uid', (int) $row['id']);
        $session->set('login_at', time());
        self::$loaded = false;
        self::$user   = null;
    }

    public static function logout(): void
    {
        session()->destroy();
        self::$loaded = true;
        self::$user   = null;
    }

    /** Reset cache user (setelah profil diubah). */
    public static function refresh(): void
    {
        self::$loaded = false;
        self::$user   = null;
    }
}
