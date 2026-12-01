<?php

namespace App\Controllers;

use App\Libraries\Audit;
use App\Libraries\Migrator;
use App\Models\KategoriModel;
use App\Models\PengaturanModel;
use App\Models\UserModel;
use Config\Database;

/**
 * Instalasi pertama lewat browser (tanpa "php spark migrate").
 * Hanya aktif selama belum ada satu pun user. Bila .env berisi app.installKey, kunci itu wajib diisi.
 */
class Install extends BaseController
{
    private function sudahTerpasang(): bool
    {
        try {
            $db = Database::connect();
            return $db->tableExists('users') && $db->table('users')->countAllResults() > 0;
        } catch (\Throwable $e) {
            return false;
        }
    }

    private function dbOk(): ?string
    {
        try {
            Database::connect()->initialize();
            return null;
        } catch (\Throwable $e) {
            return 'Koneksi database gagal. Periksa pengaturan database.* pada file .env. (' . esc($e->getMessage()) . ')';
        }
    }

    public function index()
    {
        if ($this->sudahTerpasang()) {
            $this->tidakAda();
        }
        return view('install/index', [
            'dbError'  => $this->dbOk(),
            'butuhKey' => (string) env('app.installKey', '') !== '',
        ]);
    }

    public function proses()
    {
        if ($this->sudahTerpasang()) {
            $this->tidakAda();
        }
        $key = (string) env('app.installKey', '');
        if ($key !== '' && ! hash_equals($key, (string) $this->request->getPost('install_key'))) {
            return redirect()->back()->withInput()->with('error', 'Kunci instalasi salah.');
        }
        $rules = [
            'nama'     => 'required|min_length[3]|max_length[150]',
            'username' => 'required|alpha_dash|min_length[4]|max_length[50]',
            'email'    => 'permit_empty|valid_email|max_length[150]',
            'password' => 'required|min_length[8]|max_length[100]|regex_match[/^(?=.*[a-z])(?=.*[A-Z])(?=.*\d).+$/]',
            'password2' => 'required|matches[password]',
        ];
        if (! $this->validate($rules)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }
        if ($e = $this->dbOk()) {
            return redirect()->back()->withInput()->with('error', $e);
        }

        [$ok, $pesan] = Migrator::jalankan(false);
        if (! $ok) {
            return redirect()->back()->withInput()->with('error', 'Migrasi gagal: ' . $pesan);
        }

        $users = new UserModel();
        $users->auditSenyap = true;
        $users->insert([
            'nama' => trim((string) $this->request->getPost('nama')),
            'username' => trim((string) $this->request->getPost('username')),
            'email' => trim((string) $this->request->getPost('email')) ?: null,
            'password' => password_hash((string) $this->request->getPost('password'), PASSWORD_DEFAULT),
            'role' => 'superadmin', 'jabatan' => 'Super Administrator', 'is_active' => 1,
        ]);

        $kat = new KategoriModel();
        $kat->auditSenyap = true;
        foreach ([['UM', 'Umum'], ['UD', 'Undangan'], ['PM', 'Permohonan'], ['PR', 'Pemberitahuan'], ['LP', 'Laporan'], ['KR', 'Kerja Sama']] as [$kode, $nama]) {
            $kat->insert(['kode' => $kode, 'nama' => $nama]);
        }

        $set = new PengaturanModel();
        $set->auditSenyap = true;
        $set->simpan('app_nama', 'E-Disposisi');
        $set->simpan('instansi_nama', 'Nama Instansi Anda');
        $set->simpan('prefix_agenda', 'AG');
        $set->simpan('max_upload_mb', '10');

        $demo = '';
        if ($this->request->getPost('demo')) {
            $demoPass = 'Demo#' . random_int(100000, 999999);
            $demoUsers = [
                ['Admin Demo', 'admin', 'admin', 'Kepala Sub Bagian Umum'],
                ['Operator Demo', 'operator', 'operator', 'Staf Persuratan'],
                ['Pejabat Demo 1', 'pejabat1', 'pejabat', 'Kepala Bagian'],
                ['Pejabat Demo 2', 'pejabat2', 'pejabat', 'Sekretaris'],
            ];
            foreach ($demoUsers as [$n, $u, $r, $j]) {
                $users->insert(['nama' => $n, 'username' => $u, 'password' => password_hash($demoPass, PASSWORD_DEFAULT), 'role' => $r, 'jabatan' => $j, 'is_active' => 1, 'must_change_password' => 1]);
            }
            $demo = " Akun demo (admin, operator, pejabat1, pejabat2) dibuat dengan password: {$demoPass} — wajib diganti saat login pertama.";
        }

        Audit::log('install', 'sistem', null, 'Instalasi aplikasi selesai');
        return redirect()->to('/masuk')->with('success', 'Instalasi berhasil. Silakan masuk sebagai superadmin.' . $demo);
    }
}
