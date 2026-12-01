<?php

namespace App\Controllers;

use App\Libraries\Auth;
use App\Models\UserModel;

class Pengguna extends BaseController
{
    private UserModel $um;
    private const PASS_RULE = 'required|min_length[8]|max_length[100]|regex_match[/^(?=.*[a-z])(?=.*[A-Z])(?=.*\d).+$/]';

    public function __construct()
    {
        $this->um = new UserModel();
    }

    /** Role yang boleh diberikan oleh user saat ini. */
    private function roleBoleh(): array
    {
        return Auth::is('superadmin') ? ['superadmin', 'admin', 'operator', 'pejabat'] : ['admin', 'operator', 'pejabat'];
    }

    /** Admin tidak boleh menyentuh akun superadmin. */
    private function ambil(int $id): array
    {
        $x = $this->um->find($id);
        if (! $x || ($x['role'] === 'superadmin' && ! Auth::is('superadmin'))) {
            $this->tidakAda();
        }
        return $x;
    }

    private function jumlahSuperadminAktif(): int
    {
        return $this->um->builder()->where('role', 'superadmin')->where('is_active', 1)->where('deleted_at', null)->countAllResults();
    }

    public function index()
    {
        $q = q_param('q');
        $role = q_param('role');
        $b = $this->um->builder()->where('deleted_at', null);
        if (! Auth::is('superadmin')) {
            $b->where('role !=', 'superadmin');
        }
        if ($q !== '') {
            $b->groupStart()->like('nama', $q)->orLike('username', $q)->orLike('email', $q)->orLike('jabatan', $q)->orLike('nip', $q)->groupEnd();
        }
        if (isset(Auth::ROLES[$role])) {
            $b->where('role', $role);
        }
        $b->orderBy('nama', 'ASC');
        [$rows, $pager, $total] = $this->paginasi($b);
        return view('pengguna/index', compact('rows', 'pager', 'total', 'q', 'role'));
    }

    public function tambah()
    {
        return view('pengguna/form', ['u' => null, 'roles' => $this->roleBoleh()]);
    }

    private function aturanProfil(?int $id): array
    {
        return [
            'nama'       => 'required|min_length[3]|max_length[150]',
            'username'   => 'required|alpha_dash|min_length[4]|max_length[50]|is_unique[users.username' . ($id ? ',id,' . $id : '') . ']',
            'email'      => 'permit_empty|valid_email|max_length[150]',
            'role'       => 'required|in_list[' . implode(',', $this->roleBoleh()) . ']',
            'jabatan'    => 'permit_empty|max_length[150]',
            'nip'        => 'permit_empty|max_length[30]',
            'unit_kerja' => 'permit_empty|max_length[150]',
            'telepon'    => 'permit_empty|max_length[30]',
        ];
    }

    private function dataForm(): array
    {
        $g = fn ($k) => trim((string) $this->request->getPost($k)) ?: null;
        return [
            'nama' => trim((string) $this->request->getPost('nama')),
            'username' => trim((string) $this->request->getPost('username')),
            'email' => $g('email'), 'role' => $this->request->getPost('role'),
            'jabatan' => $g('jabatan'), 'nip' => $g('nip'), 'unit_kerja' => $g('unit_kerja'), 'telepon' => $g('telepon'),
        ];
    }

    public function simpan()
    {
        if (! $this->validate($this->aturanProfil(null) + ['password' => self::PASS_RULE])) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }
        $this->um->insert($this->dataForm() + [
            'password' => password_hash((string) $this->request->getPost('password'), PASSWORD_DEFAULT),
            'is_active' => 1,
            'must_change_password' => $this->request->getPost('wajib_ganti') ? 1 : 0,
        ]);
        return redirect()->to('/pengguna')->with('success', 'Pengguna berhasil ditambahkan.');
    }

    public function ubah(int $id)
    {
        return view('pengguna/form', ['u' => $this->ambil($id), 'roles' => $this->roleBoleh()]);
    }

    public function perbarui(int $id)
    {
        $x = $this->ambil($id);
        $rules = $this->aturanProfil($id);
        $diri = $id === Auth::id();
        $data = $this->dataForm();
        if ($diri) {
            $data['role'] = $x['role']; // tidak boleh mengubah role sendiri
            unset($rules['role']);
        } elseif ($x['role'] === 'superadmin' && $data['role'] !== 'superadmin' && $this->jumlahSuperadminAktif() <= 1) {
            return redirect()->back()->withInput()->with('error', 'Tidak dapat menurunkan role superadmin terakhir.');
        }
        if (! $this->validate($rules)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }
        $this->um->update($id, $data);
        return redirect()->to('/pengguna')->with('success', 'Data pengguna diperbarui.');
    }

    public function aktif(int $id)
    {
        $x = $this->ambil($id);
        if ($id === Auth::id()) {
            return $this->gagal('Anda tidak dapat menonaktifkan akun sendiri.');
        }
        $baru = (int) $x['is_active'] ? 0 : 1;
        if (! $baru && $x['role'] === 'superadmin' && $this->jumlahSuperadminAktif() <= 1) {
            return $this->gagal('Superadmin aktif terakhir tidak dapat dinonaktifkan.');
        }
        $this->um->update($id, ['is_active' => $baru, 'failed_attempts' => 0, 'locked_until' => null]);
        return $this->sukses($baru ? 'Akun diaktifkan.' : 'Akun dinonaktifkan.');
    }

    public function resetPassword(int $id)
    {
        $x = $this->ambil($id);
        $baru = 'Tmp#' . random_int(100000, 999999) . 'a';
        $this->um->update($id, ['password' => password_hash($baru, PASSWORD_DEFAULT), 'must_change_password' => 1, 'failed_attempts' => 0, 'locked_until' => null]);
        return $this->sukses("Password {$x['username']} direset menjadi: {$baru} (wajib diganti saat login berikutnya). Catat sekarang, tidak ditampilkan lagi.");
    }

    public function hapus(int $id)
    {
        $x = $this->ambil($id);
        if ($id === Auth::id()) {
            return $this->gagal('Anda tidak dapat menghapus akun sendiri.');
        }
        if ($x['role'] === 'superadmin' && $this->jumlahSuperadminAktif() <= 1) {
            return $this->gagal('Superadmin terakhir tidak dapat dihapus.');
        }
        $this->um->delete($id);
        return redirect()->to('/pengguna')->with('success', 'Pengguna dipindahkan ke tong sampah.');
    }
}
