<?php

namespace App\Controllers;

use App\Libraries\Access;
use App\Libraries\DisposisiService;
use App\Models\DisposisiModel;
use App\Models\LampiranModel;
use App\Models\SuratModel;
use App\Models\UserModel;

class Disposisi extends BaseController
{
    private DisposisiModel $dm;
    private DisposisiService $svc;

    public function __construct()
    {
        $this->dm  = new DisposisiModel();
        $this->svc = new DisposisiService();
    }

    public function index()
    {
        $u   = $this->user();
        $tab = q_param('tab', 'masuk');
        if (! in_array($tab, ['masuk', 'keluar', 'semua'], true) || ($tab === 'semua' && ! Access::isAdmin())) {
            $tab = 'masuk';
        }
        $filter = ['q' => q_param('q'), 'status' => q_param('status'), 'prioritas' => q_param('prioritas')];

        $b = $this->dm->dasar();
        if ($tab === 'masuk') {
            $b->where('d.kepada_id', $u['id']);
        } elseif ($tab === 'keluar') {
            $b->where('d.dari_id', $u['id']);
        } else {
            Access::batasiSurat($b, $u, 's');
        }
        if ($filter['q'] !== '') {
            $b->groupStart()->like('s.perihal', $filter['q'])->orLike('s.nomor_surat', $filter['q'])->orLike('s.nomor_agenda', $filter['q'])
                ->orLike('s.asal_surat', $filter['q'])->orLike('df.nama', $filter['q'])->orLike('kp.nama', $filter['q'])->groupEnd();
        }
        if (array_key_exists($filter['status'], DisposisiModel::STATUS)) {
            $b->where('d.status', $filter['status']);
        }
        if (array_key_exists($filter['prioritas'], DisposisiModel::PRIORITAS)) {
            $b->where('d.prioritas', $filter['prioritas']);
        }
        $b->orderBy('d.id', 'DESC');
        [$rows, $pager, $total] = $this->paginasi($b);

        $hitung = fn (string $kolom) => $this->dm->builder()->where($kolom, $u['id'])->where('status', 'menunggu')->where('deleted_at', null)->countAllResults();
        return view('disposisi/index', [
            'rows' => $rows, 'pager' => $pager, 'total' => $total, 'filter' => $filter, 'tab' => $tab,
            'menungguMasuk' => $hitung('kepada_id'),
        ]);
    }

    public function detail(int $id)
    {
        $u = $this->user();
        $d = $this->dm->dasar()->where('d.id', $id)->get()->getRowArray();
        if (! $d || ! Access::bisaLihatDisposisi($d)) {
            $this->tidakAda();
        }
        // tandai dibaca
        if ((int) $d['kepada_id'] === (int) $u['id'] && ! $d['dibaca_at']) {
            $this->dm->auditSenyap = true;
            $this->dm->update($id, ['dibaca_at' => date('Y-m-d H:i:s')]);
            $d['dibaca_at'] = date('Y-m-d H:i:s');
        }
        $surat = (new SuratModel())->find($d['surat_id']);
        $riwayat = $this->dm->dasar()->where('d.surat_id', $d['surat_id'])->orderBy('d.id', 'ASC')->get()->getResultArray();
        $adalahPenerima = (int) $d['kepada_id'] === (int) $u['id'];

        return view('disposisi/detail', [
            'd' => $d, 'surat' => $surat, 'riwayat' => $riwayat,
            'lampiran' => (new LampiranModel())->where('surat_id', $d['surat_id'])->findAll(),
            'penerima' => (new UserModel())->penerima((int) $u['id']),
            'bisaPutuskan' => $adalahPenerima && in_array($d['status'], ['menunggu', 'disetujui'], true),
            'bisaTarik' => $d['status'] === 'menunggu' && ((int) $d['dari_id'] === (int) $u['id'] || $u['role'] === 'superadmin'),
            'bisaLihatSurat' => Access::bisaLihatSurat((int) $d['surat_id']),
        ]);
    }

    private function hasil(array $r, ?string $kembali = null)
    {
        [$ok, $pesan] = $r;
        $res = $kembali ? redirect()->to($kembali) : redirect()->back();
        return $res->with($ok ? 'success' : 'error', $pesan);
    }

    private function dataDisposisi(): array
    {
        return [
            'penerima'    => (array) $this->request->getPost('penerima'),
            'instruksi'   => (array) $this->request->getPost('instruksi'),
            'catatan'     => (string) $this->request->getPost('catatan'),
            'prioritas'   => (string) $this->request->getPost('prioritas'),
            'batas_waktu' => (string) $this->request->getPost('batas_waktu'),
        ];
    }

    public function buat(int $suratId)
    {
        $surat = (new SuratModel())->find($suratId);
        if (! $surat) {
            $this->tidakAda();
        }
        return $this->hasil($this->svc->buat($surat, $this->user(), $this->dataDisposisi()), '/surat/' . $suratId);
    }

    public function setujui(int $id)
    {
        return $this->hasil($this->svc->setujui($id, $this->user(), trim((string) $this->request->getPost('catatan'))), '/disposisi/' . $id);
    }

    public function tolak(int $id)
    {
        return $this->hasil($this->svc->tolak($id, $this->user(), trim((string) $this->request->getPost('catatan'))), '/disposisi/' . $id);
    }

    public function teruskan(int $id)
    {
        return $this->hasil($this->svc->teruskan($id, $this->user(), $this->dataDisposisi()), '/disposisi/' . $id);
    }

    public function selesai(int $id)
    {
        return $this->hasil($this->svc->selesai($id, $this->user(), (string) $this->request->getPost('catatan')), '/disposisi/' . $id);
    }

    public function tarik(int $id)
    {
        $d = $this->dm->find($id);
        $r = $this->svc->tarik($id, $this->user());
        return $this->hasil($r, $d ? '/surat/' . $d['surat_id'] : '/disposisi');
    }
}
