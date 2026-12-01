<?php

namespace App\Controllers;

use App\Libraries\Access;
use App\Libraries\Audit;
use App\Libraries\FileStore;
use App\Models\DisposisiModel;
use App\Models\KategoriModel;
use App\Models\LampiranModel;
use App\Models\SuratModel;
use App\Models\UserModel;

class Surat extends BaseController
{
    private SuratModel $sm;

    public function __construct()
    {
        $this->sm = new SuratModel();
    }

    private function aturan(): array
    {
        return [
            'nomor_surat'    => 'required|max_length[120]',
            'tanggal_surat'  => 'required|valid_date[Y-m-d]',
            'tanggal_terima' => 'required|valid_date[Y-m-d]',
            'asal_surat'     => 'required|max_length[200]',
            'perihal'        => 'required|max_length[255]',
            'ringkasan'      => 'permit_empty|max_length[5000]',
            'kategori_id'    => 'permit_empty|is_natural_no_zero',
            'sifat'          => 'required|in_list[biasa,penting,segera,rahasia]',
        ];
    }

    private function dataForm(): array
    {
        $kat = (int) $this->request->getPost('kategori_id');
        if ($kat && ! (new KategoriModel())->find($kat)) {
            $kat = 0;
        }
        return [
            'nomor_surat'    => trim((string) $this->request->getPost('nomor_surat')),
            'tanggal_surat'  => $this->request->getPost('tanggal_surat'),
            'tanggal_terima' => $this->request->getPost('tanggal_terima'),
            'asal_surat'     => trim((string) $this->request->getPost('asal_surat')),
            'perihal'        => trim((string) $this->request->getPost('perihal')),
            'ringkasan'      => trim((string) $this->request->getPost('ringkasan')) ?: null,
            'kategori_id'    => $kat ?: null,
            'sifat'          => $this->request->getPost('sifat'),
        ];
    }

    /** Ambil surat yang boleh dilihat user, atau 404. */
    private function ambil(int $id): array
    {
        $s = $this->sm->find($id);
        if (! $s || ! Access::bisaLihatSurat($id)) {
            $this->tidakAda();
        }
        return $s;
    }

    public function index()
    {
        $filter = [
            'q' => q_param('q'), 'status' => q_param('status'), 'sifat' => q_param('sifat'),
            'kategori_id' => q_param('kategori_id'), 'dari' => q_param('dari'), 'sampai' => q_param('sampai'),
        ];
        $b = $this->sm->daftarUntuk($this->user(), $filter)->orderBy('s.tanggal_terima', 'DESC')->orderBy('s.id', 'DESC');
        [$rows, $pager, $total] = $this->paginasi($b);
        return view('surat/index', [
            'rows' => $rows, 'pager' => $pager, 'total' => $total, 'filter' => $filter,
            'kategori' => (new KategoriModel())->orderBy('nama')->findAll(),
        ]);
    }

    public function tambah()
    {
        return view('surat/form', [
            'surat' => null,
            'kategori' => (new KategoriModel())->orderBy('nama')->findAll(),
            'nomorAgenda' => $this->sm->nomorAgendaBaru(),
        ]);
    }

    public function simpan()
    {
        if (! $this->validate($this->aturan())) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }
        $data = $this->dataForm() + [
            'nomor_agenda' => $this->sm->nomorAgendaBaru($this->request->getPost('tanggal_terima')),
            'status'       => 'baru',
            'created_by'   => $this->user()['id'],
        ];
        $id = $this->sm->insert($data);
        if (! $id) {
            return redirect()->back()->withInput()->with('error', 'Gagal menyimpan surat.');
        }
        $galat = $this->simpanLampiran((int) $id);
        $pesan = 'Surat ' . $data['nomor_agenda'] . ' berhasil dicatat.';
        $r = redirect()->to('/surat/' . $id)->with('success', $pesan);
        return $galat ? $r->with('warning', implode(' ', $galat)) : $r;
    }

    /** @return list<string> daftar pesan galat */
    private function simpanLampiran(int $suratId): array
    {
        $galat = [];
        $files = $this->request->getFileMultiple('lampiran') ?: [];
        $lm = new LampiranModel();
        foreach ($files as $f) {
            if ($f->getError() === UPLOAD_ERR_NO_FILE) {
                continue;
            }
            $hasil = FileStore::simpan($f);
            if (is_string($hasil)) {
                $galat[] = $hasil;
                continue;
            }
            $lm->insert($hasil + ['surat_id' => $suratId, 'uploaded_by' => $this->user()['id']]);
        }
        return $galat;
    }

    public function detail(int $id)
    {
        $s = $this->ambil($id);
        $u = $this->user();
        $dm = new DisposisiModel();
        $kat = $s['kategori_id'] ? (new KategoriModel())->find($s['kategori_id']) : null;
        $pembuat = $s['created_by'] ? (new UserModel())->withDeleted()->find($s['created_by']) : null;
        $lampiran = (new LampiranModel())->where('surat_id', $id)->orderBy('id')->findAll();
        $disposisi = $dm->dasar()->where('d.surat_id', $id)->orderBy('d.id', 'ASC')->get()->getResultArray();
        Audit::log('lihat', 'surat', $id, 'Membuka detail surat ' . $s['nomor_agenda']);

        return view('surat/detail', [
            'surat' => $s, 'kategori' => $kat, 'pembuat' => $pembuat, 'lampiran' => $lampiran, 'disposisi' => $disposisi,
            'bisaKelola' => Access::bisaKelolaSurat($s),
            'bisaBuat'   => Access::bisaBuatDisposisiAwal($u),
            'penerima'   => (new UserModel())->penerima((int) $u['id']),
        ]);
    }

    public function ubah(int $id)
    {
        $s = $this->ambil($id);
        if (! Access::bisaKelolaSurat($s)) {
            $this->tidakAda();
        }
        return view('surat/form', [
            'surat' => $s, 'kategori' => (new KategoriModel())->orderBy('nama')->findAll(), 'nomorAgenda' => $s['nomor_agenda'],
        ]);
    }

    public function perbarui(int $id)
    {
        $s = $this->ambil($id);
        if (! Access::bisaKelolaSurat($s)) {
            $this->tidakAda();
        }
        if (! $this->validate($this->aturan())) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }
        $this->sm->update($id, $this->dataForm());
        $galat = $this->simpanLampiran($id);
        $r = redirect()->to('/surat/' . $id)->with('success', 'Surat berhasil diperbarui.');
        return $galat ? $r->with('warning', implode(' ', $galat)) : $r;
    }

    public function tambahLampiran(int $id)
    {
        $s = $this->ambil($id);
        if (! Access::bisaKelolaSurat($s)) {
            $this->tidakAda();
        }
        $galat = $this->simpanLampiran($id);
        $r = redirect()->to('/surat/' . $id . '#lampiran');
        if ($galat) {
            return $r->with('error', implode(' ', $galat));
        }
        return $r->with('success', 'Lampiran berhasil diunggah.');
    }

    public function hapus(int $id)
    {
        $s = $this->ambil($id);
        if (! Access::bisaKelolaSurat($s)) {
            $this->tidakAda();
        }
        $this->sm->delete($id);
        return redirect()->to('/surat')->with('success', 'Surat dipindahkan ke tong sampah.');
    }

    public function cetak(int $id)
    {
        $s = $this->ambil($id);
        $dm = new DisposisiModel();
        Audit::log('cetak', 'surat', $id, 'Mencetak lembar disposisi ' . $s['nomor_agenda']);
        return view('surat/cetak', [
            'surat' => $s,
            'kategori' => $s['kategori_id'] ? (new KategoriModel())->find($s['kategori_id']) : null,
            'disposisi' => $dm->dasar()->where('d.surat_id', $id)->orderBy('d.id', 'ASC')->get()->getResultArray(),
        ]);
    }
}
