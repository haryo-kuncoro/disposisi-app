<?php

namespace App\Controllers;

use App\Libraries\Audit;
use App\Libraries\Auth;
use App\Models\UserModel;

class Profil extends BaseController
{
    public function index()
    {
        return view('profil/index', ['u' => $this->user()]);
    }

    public function simpan()
    {
        $id = (int) Auth::id();
        if (! $this->validate([
            'nama'    => 'required|min_length[3]|max_length[150]',
            'email'   => 'permit_empty|valid_email|max_length[150]',
            'jabatan' => 'permit_empty|max_length[150]',
            'telepon' => 'permit_empty|max_length[30]',
        ])) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }
        $g = fn ($k) => trim((string) $this->request->getPost($k)) ?: null;
        (new UserModel())->update($id, ['nama' => trim((string) $this->request->getPost('nama')), 'email' => $g('email'), 'jabatan' => $g('jabatan'), 'telepon' => $g('telepon')]);
        Auth::refresh();
        return $this->sukses('Profil diperbarui.');
    }

    public function password()
    {
        return view('profil/password', ['wajib' => (int) $this->user()['must_change_password'] === 1]);
    }

    public function ubahPassword()
    {
        if (! $this->validate([
            'password_lama' => 'required|max_length[200]',
            'password_baru' => 'required|min_length[8]|max_length[100]|regex_match[/^(?=.*[a-z])(?=.*[A-Z])(?=.*\d).+$/]',
            'password_baru2' => 'required|matches[password_baru]',
        ], [
            'password_baru' => ['regex_match' => 'Password baru harus mengandung huruf besar, huruf kecil, dan angka.'],
        ])) {
            return redirect()->back()->with('errors', $this->validator->getErrors());
        }
        $um  = new UserModel();
        $row = $um->find(Auth::id());
        if (! $row || ! password_verify((string) $this->request->getPost('password_lama'), $row['password'])) {
            Audit::log('ganti_password_gagal', 'auth', Auth::id(), 'Password lama salah');
            return redirect()->back()->with('error', 'Password lama salah.');
        }
        if (password_verify((string) $this->request->getPost('password_baru'), $row['password'])) {
            return redirect()->back()->with('error', 'Password baru tidak boleh sama dengan password lama.');
        }
        $um->update($row['id'], ['password' => password_hash((string) $this->request->getPost('password_baru'), PASSWORD_DEFAULT), 'must_change_password' => 0]);
        Auth::refresh();
        return redirect()->to('/dashboard')->with('success', 'Password berhasil diganti.');
    }
}
