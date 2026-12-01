<?php

namespace App\Controllers;

use App\Libraries\Auth;
use App\Libraries\FileStore;
use App\Models\{DisposisiModel, KategoriModel, LampiranModel, SuratModel, UserModel};
use Config\Database;

/** Tong sampah: pulihkan atau hapus permanen data yang sudah dihapus (soft delete). */
class Sampah extends BaseController
{
    private const TIPE = [
        'surat'     => ['Surat', SuratModel::class, 'perihal', ['perihal', 'nomor_surat', 'nomor_agenda', 'asal_surat']],
        'disposisi' => ['Disposisi', DisposisiModel::class, 'id', []],
        'lampiran'  => ['Lampiran', LampiranModel::class, 'nama_asli', ['nama_asli']],
        'pengguna'  => ['Pengguna', UserModel::class, 'nama', ['nama', 'username', 'email']],
        'kategori'  => ['Kategori', KategoriModel::class, 'nama', ['nama', 'kode']],
    ];

    private function model(string $tipe)
    {
        if (! isset(self::TIPE[$tipe])) {
            $this->tidakAda();
        }
        $cls = self::TIPE[$tipe][1];
        return new $cls();
    }

    public function index()
    {
        $tipe = q_param('tipe', 'surat');
        if (! isset(self::TIPE[$tipe])) {
            $tipe = 'surat';
        }
        $q = q_param('q');
        $db = Database::connect();
        $tabel = match ($tipe) { 'surat' => 'surat', 'disposisi' => 'disposisi', 'lampiran' => 'lampiran', 'pengguna' => 'users', 'kategori' => 'kategori' };

        $b = $db->table($tabel)->where("$tabel.deleted_at IS NOT NULL", null, false);
        if ($tipe === 'disposisi') {
            $b->select('disposisi.*, s.perihal, s.nomor_agenda, kp.nama AS kepada_nama')
                ->join('surat s', 's.id = disposisi.surat_id', 'left')->join('users kp', 'kp.id = disposisi.kepada_id', 'left');
            if ($q !== '') {
                $b->groupStart()->like('s.perihal', $q)->orLike('kp.nama', $q)->groupEnd();
            }
        } elseif ($tipe === 'lampiran') {
            $b->select('lampiran.*, s.nomor_agenda')->join('surat s', 's.id = lampiran.surat_id', 'left');
            if ($q !== '') {
                $b->like('lampiran.nama_asli', $q);
            }
        } elseif ($q !== '') {
            $b->groupStart();
            foreach (self::TIPE[$tipe][3] as $i => $kolom) {
                $i === 0 ? $b->like("$tabel.$kolom", $q) : $b->orLike("$tabel.$kolom", $q);
            }
            $b->groupEnd();
        }
        $b->orderBy("$tabel.deleted_at", 'DESC');
        [$rows, $pager, $total] = $this->paginasi($b);

        $hitung = [];
        foreach (['surat' => 'surat', 'disposisi' => 'disposisi', 'lampiran' => 'lampiran', 'pengguna' => 'users', 'kategori' => 'kategori'] as $k => $t) {
            $hitung[$k] = $db->table($t)->where('deleted_at IS NOT NULL', null, false)->countAllResults();
        }
        return view('sampah/index', ['tipe' => $tipe, 'rows' => $rows, 'pager' => $pager, 'total' => $total, 'q' => $q, 'hitung' => $hitung, 'meta' => self::TIPE]);
    }

    public function pulihkan(string $tipe, int $id)
    {
        $m   = $this->model($tipe);
        $row = $m->onlyDeleted()->find($id);
        if (! $row) {
            $this->tidakAda();
        }
        // data anak tidak dapat dipulihkan jika surat induknya masih di tong sampah
        if (in_array($tipe, ['disposisi', 'lampiran'], true) && ! (new SuratModel())->find($row['surat_id'])) {
            return $this->gagal('Pulihkan surat induknya terlebih dahulu.');
        }
        $m->pulihkan($id);
        if ($tipe === 'disposisi' || $tipe === 'surat') {
            (new SuratModel())->hitungUlangStatus((int) ($tipe === 'surat' ? $id : $row['surat_id']));
        }
        return $this->sukses(self::TIPE[$tipe][0] . ' berhasil dipulihkan.');
    }

    public function hapusPermanen(string $tipe, int $id)
    {
        if (! Auth::is('superadmin')) {
            return service('response')->setStatusCode(403)->setBody(view('errors/forbidden'));
        }
        $m   = $this->model($tipe);
        $row = $m->onlyDeleted()->find($id);
        if (! $row) {
            $this->tidakAda();
        }
        if ($tipe === 'lampiran') {
            FileStore::hapus($row['path']);
        } elseif ($tipe === 'surat') {
            $lm = new LampiranModel();
            foreach ($lm->withDeleted()->where('surat_id', $id)->findAll() as $l) {
                FileStore::hapus($l['path']);
                $lm->delete($l['id'], true);
            }
            $dm = new DisposisiModel();
            $dm->auditSenyap = true;
            $dm->withDeleted()->where('surat_id', $id)->delete(null, true);
        }
        $m->delete($id, true);
        return $this->sukses(self::TIPE[$tipe][0] . ' dihapus permanen.');
    }
}
