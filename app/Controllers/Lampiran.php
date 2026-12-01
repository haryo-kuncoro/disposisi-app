<?php

namespace App\Controllers;

use App\Libraries\Access;
use App\Libraries\Audit;
use App\Libraries\FileStore;
use App\Models\LampiranModel;
use App\Models\SuratModel;

/**
 * Satu-satunya jalan mengakses berkas: file ada di WRITEPATH (di luar webroot)
 * dan hanya dilayani setelah pemeriksaan hak akses terhadap surat induknya.
 */
class Lampiran extends BaseController
{
    private function ambil(int $id): array
    {
        $l = (new LampiranModel())->find($id);
        if (! $l || ! Access::bisaAksesLampiran($l)) {
            $this->tidakAda();
        }
        return $l;
    }

    private function kirim(int $id, bool $inline)
    {
        $l    = $this->ambil($id);
        $full = FileStore::fullPath($l['path']);
        if (! $full) {
            $this->tidakAda();
        }
        $bolehInline = $inline && in_array($l['mime'], ['application/pdf', 'image/jpeg', 'image/png'], true);
        Audit::log($bolehInline ? 'lihat_berkas' : 'unduh', 'lampiran', $id, ($bolehInline ? 'Melihat' : 'Mengunduh') . ' berkas: ' . $l['nama_asli']);

        $res = $this->response->download($full, null)->setFileName($l['nama_asli'])->setContentType($l['mime']);
        $res->setHeader('X-Content-Type-Options', 'nosniff');
        $res->setHeader('Content-Security-Policy', "default-src 'none'; style-src 'unsafe-inline'; frame-ancestors 'self'");
        $res->setHeader('Cache-Control', 'private, no-store');
        if ($bolehInline) {
            $res->inline();
        }
        return $res;
    }

    public function unduh(int $id)
    {
        return $this->kirim($id, false);
    }

    public function lihat(int $id)
    {
        return $this->kirim($id, true);
    }

    public function hapus(int $id)
    {
        $l = $this->ambil($id);
        $s = (new SuratModel())->find($l['surat_id']);
        if (! $s || ! Access::bisaKelolaSurat($s)) {
            $this->tidakAda();
        }
        (new LampiranModel())->delete($id);
        return redirect()->to('/surat/' . $l['surat_id'] . '#lampiran')->with('success', 'Lampiran dipindahkan ke tong sampah.');
    }
}
