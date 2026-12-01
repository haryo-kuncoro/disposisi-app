<?php

namespace App\Models;

use App\Libraries\Access;

class SuratModel extends AppModel
{
    protected $table         = 'surat';
    protected $allowedFields = [
        'nomor_agenda', 'nomor_surat', 'tanggal_surat', 'tanggal_terima', 'asal_surat', 'perihal',
        'ringkasan', 'kategori_id', 'sifat', 'status', 'created_by',
    ];
    protected string $auditModul = 'surat';
    protected string $auditLabel = 'perihal';

    public const SIFAT = ['biasa' => 'Biasa', 'penting' => 'Penting', 'segera' => 'Segera', 'rahasia' => 'Rahasia'];

    /** Nomor agenda otomatis: 001/AG/12/2026 (urut per bulan). */
    public function nomorAgendaBaru(?string $tanggal = null): string
    {
        $t      = strtotime($tanggal ?: 'now');
        $bulan  = date('m', $t);
        $tahun  = date('Y', $t);
        $prefix = setting('prefix_agenda', 'AG');
        $akhir  = $this->db->table($this->table)
            ->where('tanggal_terima >=', "$tahun-$bulan-01")
            ->where('tanggal_terima <=', date('Y-m-t', $t))
            ->countAllResults();
        do {
            $akhir++;
            $nomor = sprintf('%03d/%s/%s/%s', $akhir, $prefix, $bulan, $tahun);
            $ada = $this->db->table($this->table)->where('nomor_agenda', $nomor)->countAllResults();
        } while ($ada > 0);
        return $nomor;
    }

    /** Builder daftar surat yang boleh dilihat user, lengkap dengan join. */
    public function daftarUntuk(array $user, array $filter = [])
    {
        $b = $this->db->table('surat s')
            ->select('s.*, k.nama AS kategori_nama, u.nama AS pembuat_nama')
            ->join('kategori k', 'k.id = s.kategori_id', 'left')
            ->join('users u', 'u.id = s.created_by', 'left')
            ->where('s.deleted_at', null);
        Access::batasiSurat($b, $user, 's');

        if (($q = trim($filter['q'] ?? '')) !== '') {
            $b->groupStart()
                ->like('s.perihal', $q)->orLike('s.nomor_surat', $q)->orLike('s.nomor_agenda', $q)
                ->orLike('s.asal_surat', $q)
              ->groupEnd();
        }
        foreach (['status', 'sifat'] as $f) {
            if (! empty($filter[$f])) {
                $b->where("s.$f", $filter[$f]);
            }
        }
        if (! empty($filter['kategori_id'])) {
            $b->where('s.kategori_id', (int) $filter['kategori_id']);
        }
        if (! empty($filter['dari'])) {
            $b->where('s.tanggal_terima >=', $filter['dari']);
        }
        if (! empty($filter['sampai'])) {
            $b->where('s.tanggal_terima <=', $filter['sampai']);
        }
        return $b;
    }

    /** Hitung ulang status surat berdasarkan seluruh disposisinya. */
    public function hitungUlangStatus(int $suratId): void
    {
        $rows = $this->db->table('disposisi')->select('status, COUNT(*) AS n')
            ->where('surat_id', $suratId)->where('deleted_at', null)->groupBy('status')
            ->get()->getResultArray();
        $c = array_column($rows, 'n', 'status');
        $total = array_sum($c);
        if ($total === 0) {
            $status = 'baru';
        } elseif (($c['menunggu'] ?? 0) + ($c['disetujui'] ?? 0) > 0) {
            $status = 'proses';
        } elseif (($c['selesai'] ?? 0) > 0) {
            $status = 'selesai';
        } elseif (($c['ditolak'] ?? 0) > 0) {
            $status = 'ditolak';
        } else {
            $status = 'proses';
        }
        $this->db->table($this->table)->where('id', $suratId)->update(['status' => $status, 'updated_at' => date('Y-m-d H:i:s')]);
    }
}
