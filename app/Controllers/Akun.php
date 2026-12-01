<?php

namespace App\Controllers;

use App\Libraries\Audit;
use App\Libraries\Auth;
use App\Libraries\Captcha;
use App\Models\UserModel;
use Config\Database;

class Akun extends BaseController
{
    private const MAX_GAGAL = 5;
    private const KUNCI_MENIT = 15;

    private function sudahInstall(): bool
    {
        try {
            $db = Database::connect();
            return $db->tableExists('users') && $db->table('users')->countAllResults() > 0;
        } catch (\Throwable $e) {
            return false;
        }
    }

    public function masuk()
    {
        if (! $this->sudahInstall()) {
            return redirect()->to('/install');
        }
        if (Auth::user()) {
            return redirect()->to('/dashboard');
        }
        return view('auth/login');
    }

    /** Tantangan captcha (GET, tersimpan di session; tidak mengubah data apa pun). */
    public function tantangan()
    {
        if (! service('throttler')->check('captcha_' . md5($this->request->getIPAddress()), 30, MINUTE)) {
            return $this->response->setStatusCode(429)->setJSON(['error' => 'Terlalu banyak permintaan.']);
        }
        return $this->response->setHeader('Cache-Control', 'no-store')->setJSON(Captcha::tantangan());
    }

    public function prosesMasuk()
    {
        // Verifikasi "Saya bukan robot" HARUS lolos sebelum kredensial diperiksa.
        $honeypot = trim((string) $this->request->getPost('website'));
        $lolos = $honeypot === '' && Captcha::verifikasi(
            (string) $this->request->getPost('captcha_nonce'),
            (string) $this->request->getPost('captcha_solusi')
        );
        if (! $lolos) {
            Audit::log('captcha_gagal', 'auth', null, 'Verifikasi bukan-robot gagal/tidak diselesaikan saat login: ' . mb_substr((string) $this->request->getPost('login'), 0, 60));
            return redirect()->back()->withInput()->with('error', 'Verifikasi "Saya bukan robot" belum selesai atau tidak valid. Silakan centang kembali.');
        }

        if (! $this->validate([
            'login'    => 'required|max_length[150]',
            'password' => 'required|max_length[200]',
        ])) {
            return redirect()->back()->withInput()->with('error', 'Username/email dan password wajib diisi.');
        }

        $ip = $this->request->getIPAddress();
        if (! service('throttler')->check('login_' . md5($ip), 20, MINUTE)) {
            return redirect()->back()->withInput()->with('error', 'Terlalu banyak percobaan dari alamat Anda. Coba lagi sebentar lagi.');
        }

        $login = trim((string) $this->request->getPost('login'));
        $pass  = (string) $this->request->getPost('password');
        $db    = Database::connect();
        $row   = $db->table('users')->groupStart()->where('username', $login)->orWhere('email', $login)->groupEnd()
            ->where('deleted_at', null)->get()->getRowArray();

        $dummy = '$2y$10$usesomesillystringfore7hnbRJHxXVLeakoG8K30oukPsA.ztMG'; // samakan waktu proses
        $now = date('Y-m-d H:i:s');

        if ($row && $row['locked_until'] && $row['locked_until'] > $now) {
            Audit::log('login_ditolak', 'auth', $row['id'], 'Login ke akun terkunci: ' . mb_substr($login, 0, 60), null, null, ['id' => $row['id'], 'username' => $row['username'], 'role' => $row['role']]);
            return redirect()->back()->withInput()->with('error', 'Akun terkunci sementara karena terlalu banyak percobaan gagal. Coba lagi nanti.');
        }

        $benar = password_verify($pass, $row['password'] ?? $dummy) && $row;
        if (! $benar) {
            if ($row) {
                $gagal = (int) $row['failed_attempts'] + 1;
                $upd = ['failed_attempts' => $gagal];
                if ($gagal >= self::MAX_GAGAL) {
                    $upd = ['failed_attempts' => 0, 'locked_until' => date('Y-m-d H:i:s', time() + self::KUNCI_MENIT * 60)];
                }
                $db->table('users')->where('id', $row['id'])->update($upd);
            }
            Audit::log('login_gagal', 'auth', $row['id'] ?? null, 'Login gagal untuk: ' . mb_substr($login, 0, 60));
            return redirect()->back()->withInput()->with('error', 'Username/email atau password salah.');
        }
        if (! (int) $row['is_active']) {
            Audit::log('login_ditolak', 'auth', $row['id'], 'Login akun nonaktif', null, null, ['id' => $row['id'], 'username' => $row['username'], 'role' => $row['role']]);
            return redirect()->back()->withInput()->with('error', 'Akun Anda dinonaktifkan. Hubungi administrator.');
        }

        $upd = ['failed_attempts' => 0, 'locked_until' => null, 'last_login' => $now, 'last_ip' => $ip];
        if (password_needs_rehash($row['password'], PASSWORD_DEFAULT)) {
            $upd['password'] = password_hash($pass, PASSWORD_DEFAULT);
        }
        $db->table('users')->where('id', $row['id'])->update($upd);

        $intended = session()->get('intended');
        Auth::login($row);
        Audit::log('login', 'auth', $row['id'], 'Login berhasil');

        return redirect()->to($this->amanUrl($intended))->with('success', 'Selamat datang, ' . $row['nama'] . '.');
    }

    public function keluar()
    {
        if (Auth::user()) {
            Audit::log('logout', 'auth', Auth::id(), 'Logout');
        }
        Auth::logout();
        return redirect()->to('/masuk')->with('success', 'Anda telah keluar.');
    }
}
