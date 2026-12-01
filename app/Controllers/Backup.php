<?php

namespace App\Controllers;

use App\Libraries\Audit;
use App\Libraries\Backup as Bk;

class Backup extends BaseController
{
    public function index()
    {
        return view('backup/index', ['daftar' => Bk::daftar(), 'didukung' => Bk::didukung()]);
    }

    public function buat()
    {
        try {
            $r = Bk::buat('manual');
        } catch (\Throwable $e) {
            return $this->gagal('Backup gagal: ' . $e->getMessage());
        }
        Audit::log('backup_buat', 'backup', $r['nama'], 'Membuat backup database (' . $r['tabel'] . ' tabel, ' . $r['baris'] . ' baris)');
        return $this->sukses('Backup berhasil dibuat: ' . $r['nama']);
    }

    public function unduh(string $nama)
    {
        $p = Bk::path($nama);
        if (! $p) {
            $this->tidakAda();
        }
        Audit::log('backup_unduh', 'backup', $nama, 'Mengunduh backup database');
        return $this->response->download($p, null)->setFileName($nama)->setContentType('application/sql');
    }

    public function hapus(string $nama)
    {
        if (! Bk::hapus($nama)) {
            $this->tidakAda();
        }
        Audit::log('backup_hapus', 'backup', $nama, 'Menghapus file backup');
        return $this->sukses('File backup dihapus.');
    }

    public function pulihkan(string $nama)
    {
        if (trim((string) $this->request->getPost('konfirmasi')) !== 'PULIHKAN') {
            return $this->gagal('Konfirmasi tidak sesuai. Ketik PULIHKAN untuk melanjutkan.');
        }
        try {
            $r = Bk::pulihkan($nama);
        } catch (\Throwable $e) {
            Audit::log('backup_pulihkan_gagal', 'backup', $nama, 'Restore gagal: ' . $e->getMessage());
            return $this->gagal('Restore gagal: ' . $e->getMessage());
        }
        // catat setelah restore (tabel audit_log ikut dikembalikan ke kondisi backup)
        Audit::log('backup_pulihkan', 'backup', $nama, 'Memulihkan database dari backup (' . $r['pernyataan'] . ' pernyataan). Backup pengaman: ' . $r['pengaman']);
        return $this->sukses('Database berhasil dipulihkan. Backup pengaman: ' . $r['pengaman']);
    }
}
