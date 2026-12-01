<?php

namespace App\Libraries;

use Config\Database;

class Notifier
{
    public static function kirim(int $userId, string $judul, ?string $pesan = null, ?string $url = null): void
    {
        try {
            Database::connect()->table('notifikasi')->insert([
                'user_id'    => $userId,
                'judul'      => mb_substr($judul, 0, 150),
                'pesan'      => $pesan !== null ? mb_substr($pesan, 0, 500) : null,
                'url'        => $url,
                'created_at' => date('Y-m-d H:i:s'),
            ]);
        } catch (\Throwable $e) {
            log_message('error', 'Notifikasi gagal: ' . $e->getMessage());
        }
    }
}
