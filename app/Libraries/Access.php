<?php

namespace App\Libraries;

use CodeIgniter\Database\BaseBuilder;
use Config\Database;

/**
 * Aturan hak akses terpusat.
 *  - superadmin : semua surat
 *  - admin/operator : semua surat non-rahasia + surat yang dibuat/menjadi bagian disposisinya
 *  - pejabat : hanya surat yang terlibat dalam disposisinya (penerima / pengirim) atau dibuatnya
 *  - surat bersifat "rahasia" hanya untuk pembuat, pihak terlibat, dan superadmin
 */
class Access
{
    /** Batasi query surat sesuai user. $alias = alias tabel surat. */
    public static function batasiSurat(BaseBuilder $b, array $user, string $alias = 'surat'): void
    {
        if ($user['role'] === 'superadmin') {
            return;
        }
        $uid = (int) $user['id'];
        $terlibat = "EXISTS (SELECT 1 FROM disposisi dx WHERE dx.surat_id = {$alias}.id AND dx.deleted_at IS NULL "
            . "AND (dx.kepada_id = {$uid} OR dx.dari_id = {$uid}))";

        $b->groupStart();
        if (in_array($user['role'], ['admin', 'operator'], true)) {
            $b->groupStart()->where("{$alias}.sifat !=", 'rahasia')->groupEnd();
            $b->orWhere("{$alias}.created_by", $uid);
        } else {
            $b->where("{$alias}.created_by", $uid);
        }
        $b->orWhere($terlibat, null, false);
        $b->groupEnd();
    }

    public static function bisaLihatSurat(int $suratId, ?array $user = null): bool
    {
        $user ??= Auth::user();
        if (! $user) {
            return false;
        }
        $b = Database::connect()->table('surat')->where('surat.id', $suratId)->where('surat.deleted_at', null);
        self::batasiSurat($b, $user, 'surat');
        return $b->countAllResults() > 0;
    }

    /** Boleh mengubah/menghapus surat. */
    public static function bisaKelolaSurat(array $surat, ?array $user = null): bool
    {
        $user ??= Auth::user();
        if (! $user) {
            return false;
        }
        if (in_array($user['role'], ['superadmin', 'admin'], true)) {
            return self::bisaLihatSurat((int) $surat['id'], $user);
        }
        return $user['role'] === 'operator' && (int) $surat['created_by'] === (int) $user['id'];
    }

    /** Boleh membuat disposisi awal untuk surat. */
    public static function bisaBuatDisposisiAwal(?array $user = null): bool
    {
        $user ??= Auth::user();
        return $user && in_array($user['role'], ['superadmin', 'admin', 'operator'], true);
    }

    /** Boleh melihat/mengunduh lampiran = boleh melihat surat. */
    public static function bisaAksesLampiran(array $lampiran, ?array $user = null): bool
    {
        return self::bisaLihatSurat((int) $lampiran['surat_id'], $user);
    }

    /** Boleh melihat satu baris disposisi. */
    public static function bisaLihatDisposisi(array $d, ?array $user = null): bool
    {
        $user ??= Auth::user();
        if (! $user) {
            return false;
        }
        if (in_array($user['role'], ['superadmin', 'admin'], true)) {
            return self::bisaLihatSurat((int) $d['surat_id'], $user) || (int) $d['kepada_id'] === (int) $user['id'];
        }
        return (int) $d['kepada_id'] === (int) $user['id'] || (int) $d['dari_id'] === (int) $user['id'];
    }
}
