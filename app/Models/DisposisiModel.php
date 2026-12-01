<?php

namespace App\Models;

class DisposisiModel extends AppModel
{
    protected $table         = 'disposisi';
    protected $allowedFields = [
        'surat_id', 'parent_id', 'dari_id', 'kepada_id', 'instruksi_standar', 'catatan', 'prioritas',
        'batas_waktu', 'status', 'dibaca_at', 'keputusan_at', 'catatan_keputusan', 'selesai_at', 'laporan',
    ];
    protected string $auditModul = 'disposisi';
    protected string $auditLabel = 'id';

    public const PRIORITAS = ['rendah' => 'Rendah', 'normal' => 'Normal', 'tinggi' => 'Tinggi', 'segera' => 'Segera'];
    public const STATUS    = ['menunggu' => 'Menunggu', 'disetujui' => 'Disetujui', 'ditolak' => 'Ditolak', 'diteruskan' => 'Diteruskan', 'selesai' => 'Selesai'];

    /** Builder dasar daftar disposisi dengan nama pengirim/penerima & info surat. */
    public function dasar(bool $lengkap = true)
    {
        $b = $this->db->table('disposisi d');
        if ($lengkap) {
            $b->select('d.*, s.perihal, s.nomor_surat, s.nomor_agenda, s.asal_surat, s.sifat, '
                . 'df.nama AS dari_nama, df.jabatan AS dari_jabatan, kp.nama AS kepada_nama, kp.jabatan AS kepada_jabatan');
        }
        return $b
            ->join('surat s', 's.id = d.surat_id AND s.deleted_at IS NULL')
            ->join('users df', 'df.id = d.dari_id', 'left')
            ->join('users kp', 'kp.id = d.kepada_id', 'left')
            ->where('d.deleted_at', null);
    }
}
