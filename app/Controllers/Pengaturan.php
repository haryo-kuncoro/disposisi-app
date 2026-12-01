<?php

namespace App\Controllers;

use App\Models\PengaturanModel;

class Pengaturan extends BaseController
{
    public function index()
    {
        return view('pengaturan/index');
    }

    public function simpan()
    {
        if (! $this->validate([
            'app_nama'        => 'required|max_length[60]',
            'instansi_nama'   => 'required|max_length[150]',
            'instansi_alamat' => 'permit_empty|max_length[300]',
            'instansi_telp'   => 'permit_empty|max_length[60]',
            'prefix_agenda'   => 'required|alpha_numeric|max_length[10]',
            'max_upload_mb'   => 'required|is_natural_no_zero|less_than_equal_to[50]',
        ])) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }
        $m = new PengaturanModel();
        foreach (['app_nama', 'instansi_nama', 'instansi_alamat', 'instansi_telp', 'prefix_agenda', 'max_upload_mb'] as $k) {
            $m->simpan($k, trim((string) $this->request->getPost($k)));
        }

        $logo = $this->request->getFile('logo');
        if ($logo && $logo->getError() !== UPLOAD_ERR_NO_FILE) {
            if (! $logo->isValid() || $logo->getSize() > 1024 * 1024) {
                return redirect()->back()->with('error', 'Logo tidak valid atau lebih dari 1 MB.');
            }
            $mime = (new \finfo(FILEINFO_MIME_TYPE))->file($logo->getRealPath());
            $ext  = ['image/png' => 'png', 'image/jpeg' => 'jpg'][$mime] ?? null;
            if (! $ext || @getimagesize($logo->getRealPath()) === false) {
                return redirect()->back()->with('error', 'Logo harus berupa gambar PNG atau JPG.');
            }
            $dir = WRITEPATH . 'uploads/logo/';
            if (! is_dir($dir)) {
                mkdir($dir, 0750, true);
            }
            $nama = bin2hex(random_bytes(16)) . '.' . $ext;
            $logo->move($dir, $nama);
            $lama = setting('logo');
            $m->simpan('logo', $nama);
            if ($lama && preg_match('/^[a-f0-9]{32}\.(png|jpg)$/', $lama)) {
                @unlink($dir . $lama);
            }
        }
        return $this->sukses('Pengaturan disimpan.');
    }
}
