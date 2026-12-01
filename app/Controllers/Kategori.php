<?php

namespace App\Controllers;

use App\Models\KategoriModel;

class Kategori extends BaseController
{
    private KategoriModel $km;

    public function __construct()
    {
        $this->km = new KategoriModel();
    }

    public function index()
    {
        $q = q_param('q');
        $b = $this->km->builder()->where('deleted_at', null);
        if ($q !== '') {
            $b->groupStart()->like('nama', $q)->orLike('kode', $q)->orLike('keterangan', $q)->groupEnd();
        }
        $b->orderBy('nama');
        [$rows, $pager, $total] = $this->paginasi($b);
        return view('kategori/index', compact('rows', 'pager', 'total', 'q'));
    }

    private function rules(): array
    {
        return ['nama' => 'required|max_length[100]', 'kode' => 'permit_empty|max_length[20]', 'keterangan' => 'permit_empty|max_length[255]'];
    }

    private function data(): array
    {
        return [
            'nama' => trim((string) $this->request->getPost('nama')),
            'kode' => trim((string) $this->request->getPost('kode')) ?: null,
            'keterangan' => trim((string) $this->request->getPost('keterangan')) ?: null,
        ];
    }

    public function simpan()
    {
        if (! $this->validate($this->rules())) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }
        $this->km->insert($this->data());
        return $this->sukses('Kategori ditambahkan.');
    }

    public function perbarui(int $id)
    {
        if (! $this->km->find($id)) {
            $this->tidakAda();
        }
        if (! $this->validate($this->rules())) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }
        $this->km->update($id, $this->data());
        return $this->sukses('Kategori diperbarui.');
    }

    public function hapus(int $id)
    {
        if (! $this->km->find($id)) {
            $this->tidakAda();
        }
        $this->km->delete($id);
        return $this->sukses('Kategori dipindahkan ke tong sampah.');
    }
}
