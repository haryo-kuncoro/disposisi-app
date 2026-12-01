<?php

namespace App\Controllers;

use App\Libraries\Audit;
use App\Libraries\Migrator;

/**
 * Jalur pembaruan darurat tanpa login — dilindungi kunci rahasia `app.migrationKey` di .env.
 * Berguna setelah mengunggah kode versi baru yang skemanya berubah (login bisa gagal sebelum migrasi).
 * Nonaktif bila kunci belum diisi.
 */
class Pembaruan extends BaseController
{
    private function aktif(): bool
    {
        return (string) env('app.migrationKey', '') !== '';
    }

    public function index()
    {
        if (! $this->aktif()) {
            $this->tidakAda();
        }
        try {
            $tertunda = Migrator::jumlahTertunda();
        } catch (\Throwable $e) {
            $tertunda = null;
        }
        return view('migrasi/pembaruan', ['tertunda' => $tertunda]);
    }

    public function jalankan()
    {
        if (! $this->aktif()) {
            $this->tidakAda();
        }
        if (! service('throttler')->check('pembaruan_' . md5($this->request->getIPAddress()), 5, MINUTE)) {
            return redirect()->back()->with('error', 'Terlalu banyak percobaan. Coba lagi nanti.');
        }
        if (! hash_equals((string) env('app.migrationKey'), (string) $this->request->getPost('kunci'))) {
            Audit::log('pembaruan_gagal', 'sistem', null, 'Kunci pembaruan salah');
            return redirect()->back()->with('error', 'Kunci pembaruan salah.');
        }
        [$ok, $pesan] = Migrator::jalankan(true);
        Audit::log('migrasi', 'sistem', null, 'Pembaruan via kunci: ' . $pesan);
        return redirect()->back()->with($ok ? 'success' : 'error', $pesan);
    }
}
