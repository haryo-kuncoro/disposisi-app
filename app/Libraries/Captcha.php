<?php

namespace App\Libraries;

/**
 * Verifikasi "Saya bukan robot" mandiri (tanpa layanan pihak ketiga).
 *
 * Cara kerja:
 *  1. Saat kotak dicentang, browser meminta tantangan acak (nonce) yang disimpan di SESSION server.
 *  2. Browser harus menemukan angka `solusi` sehingga SHA-256("nonce:solusi") diawali N digit heksa nol
 *     (proof-of-work kecil, ~0,1–0,5 detik) — membuat pengiriman login massal otomatis menjadi mahal.
 *  3. Server memverifikasi ulang: nonce cocok dengan session, usia tantangan wajar, hash valid,
 *     dan tantangan hanya berlaku SEKALI (anti replay).
 */
class Captcha
{
    public const KESULITAN = 4;     // jumlah digit heksa nol di awal hash
    public const MIN_DETIK = 1;     // tantangan tidak boleh diselesaikan lebih cepat dari ini
    public const MAKS_DETIK = 600;  // kedaluwarsa

    /** @return array{nonce:string,kesulitan:int} */
    public static function tantangan(): array
    {
        $nonce = bin2hex(random_bytes(16));
        session()->set('captcha', ['n' => $nonce, 't' => time(), 'd' => self::KESULITAN]);
        return ['nonce' => $nonce, 'kesulitan' => self::KESULITAN];
    }

    /** Verifikasi sekali pakai: tantangan dihapus setelah dicek, apa pun hasilnya. */
    public static function verifikasi(?string $nonce, ?string $solusi): bool
    {
        $c = session()->get('captcha');
        session()->remove('captcha');
        if (! is_array($c) || ! is_string($nonce) || ! is_string($solusi)) {
            return false;
        }
        if (! hash_equals((string) $c['n'], $nonce)) {
            return false;
        }
        $umur = time() - (int) $c['t'];
        if ($umur < self::MIN_DETIK || $umur > self::MAKS_DETIK) {
            return false;
        }
        if (! preg_match('/^\d{1,12}$/', $solusi)) {
            return false;
        }
        $hash = hash('sha256', $nonce . ':' . $solusi);
        return str_starts_with($hash, str_repeat('0', (int) $c['d']));
    }
}
