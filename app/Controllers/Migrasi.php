<?php

namespace App\Controllers;

use App\Libraries\Audit;
use App\Libraries\Migrator;

class Migrasi extends BaseController
{
    public function index()
    {
        try {
            $daftar = Migrator::status();
            $galat = null;
        } catch (\Throwable $e) {
            $daftar = [];
            $galat = $e->getMessage();
        }
        return view('migrasi/index', ['daftar' => $daftar, 'galat' => $galat, 'versi' => \CodeIgniter\CodeIgniter::CI_VERSION]);
    }

    public function jalankan()
    {
        [$ok, $pesan] = Migrator::jalankan(true);
        Audit::log('migrasi', 'sistem', null, ($ok ? 'Migrasi: ' : 'Migrasi gagal: ') . $pesan);
        return redirect()->to('/migrasi')->with($ok ? 'success' : 'error', $pesan);
    }
}
