<?php

namespace App\Libraries;

use Config\Database;

/**
 * Pencatat audit log. Tidak pernah melempar exception supaya tidak mengganggu proses utama.
 */
class Audit
{
    private const MASK = ['password', 'password_baru', 'password_lama', 'csrf_test_name', 'token'];

    public static function log(
        string $aksi,
        string $modul,
        string|int|null $targetId = null,
        ?string $deskripsi = null,
        ?array $lama = null,
        ?array $baru = null,
        ?array $userOverride = null
    ): void {
        try {
            $user = $userOverride ?? Auth::user();
            $req  = service('request');
            $isWeb = $req instanceof \CodeIgniter\HTTP\IncomingRequest;
            Database::connect()->table('audit_log')->insert([
                'user_id'    => $user['id'] ?? null,
                'username'   => $user['username'] ?? null,
                'role'       => $user['role'] ?? null,
                'aksi'       => mb_substr($aksi, 0, 40),
                'modul'      => mb_substr($modul, 0, 40),
                'target_id'  => $targetId !== null ? mb_substr((string) $targetId, 0, 40) : null,
                'deskripsi'  => $deskripsi,
                'data_lama'  => $lama ? json_encode(self::mask($lama), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) : null,
                'data_baru'  => $baru ? json_encode(self::mask($baru), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) : null,
                'ip'         => $isWeb ? $req->getIPAddress() : 'cli',
                'user_agent' => $isWeb ? mb_substr((string) $req->getUserAgent(), 0, 255) : 'cli',
                'url'        => $isWeb ? mb_substr((string) $req->getUri()->getPath(), 0, 255) : null,
                'method'     => $isWeb ? strtoupper($req->getMethod()) : 'CLI',
                'created_at' => date('Y-m-d H:i:s'),
            ]);
        } catch (\Throwable $e) {
            log_message('error', 'Audit gagal: ' . $e->getMessage());
        }
    }

    private static function mask(array $data): array
    {
        foreach ($data as $k => $v) {
            if (in_array(strtolower((string) $k), self::MASK, true)) {
                $data[$k] = '***';
            } elseif (is_string($v) && mb_strlen($v) > 600) {
                $data[$k] = mb_substr($v, 0, 600) . '…';
            }
        }
        return $data;
    }
}
