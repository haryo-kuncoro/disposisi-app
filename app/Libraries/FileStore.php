<?php

namespace App\Libraries;

use CodeIgniter\HTTP\Files\UploadedFile;

/**
 * Penyimpanan berkas aman di WRITEPATH/uploads (di luar webroot).
 * - whitelist ekstensi + verifikasi MIME asli (finfo) + signature
 * - nama simpan acak tanpa ekstensi (tidak bisa dieksekusi walau terekspos)
 * - hanya diakses lewat controller yang memeriksa hak akses
 */
class FileStore
{
    /** ekstensi => daftar MIME yang valid */
    public const ALLOWED = [
        'pdf'  => ['application/pdf'],
        'doc'  => ['application/msword', 'application/x-ole-storage', 'application/CDFV2', 'application/vnd.ms-office'],
        'docx' => ['application/vnd.openxmlformats-officedocument.wordprocessingml.document', 'application/zip', 'application/octet-stream'],
        'xls'  => ['application/vnd.ms-excel', 'application/x-ole-storage', 'application/CDFV2', 'application/vnd.ms-office'],
        'xlsx' => ['application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', 'application/zip', 'application/octet-stream'],
        'ppt'  => ['application/vnd.ms-powerpoint', 'application/x-ole-storage', 'application/CDFV2', 'application/vnd.ms-office'],
        'pptx' => ['application/vnd.openxmlformats-officedocument.presentationml.presentation', 'application/zip', 'application/octet-stream'],
        'jpg'  => ['image/jpeg'],
        'jpeg' => ['image/jpeg'],
        'png'  => ['image/png'],
    ];

    public static function root(): string
    {
        return rtrim(WRITEPATH, '/\\') . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR;
    }

    /** @return array{nama_asli:string,path:string,mime:string,ukuran:int,hash:string}|string  string = pesan error */
    public static function simpan(UploadedFile $file): array|string
    {
        if (! $file->isValid() || $file->hasMoved()) {
            return 'Berkas "' . esc($file->getClientName()) . '" gagal diunggah (' . $file->getErrorString() . ').';
        }
        $maxMb = max(1, (int) setting('max_upload_mb', '10'));
        if ($file->getSize() > $maxMb * 1024 * 1024) {
            return 'Ukuran berkas melebihi batas ' . $maxMb . ' MB.';
        }
        $ext = strtolower(pathinfo($file->getClientName(), PATHINFO_EXTENSION));
        if (! isset(self::ALLOWED[$ext])) {
            return 'Tipe berkas .' . esc($ext) . ' tidak diizinkan. Gunakan: ' . implode(', ', array_keys(self::ALLOWED)) . '.';
        }
        $tmp  = $file->getRealPath();
        $mime = (new \finfo(FILEINFO_MIME_TYPE))->file($tmp) ?: 'application/octet-stream';
        if (! in_array($mime, self::ALLOWED[$ext], true)) {
            return 'Isi berkas tidak sesuai dengan ekstensi .' . $ext . '.';
        }
        // verifikasi signature tambahan
        $head = (string) file_get_contents($tmp, false, null, 0, 8);
        $ok = match ($ext) {
            'pdf'            => str_starts_with($head, '%PDF'),
            'jpg', 'jpeg'    => str_starts_with($head, "\xFF\xD8\xFF"),
            'png'            => str_starts_with($head, "\x89PNG"),
            'docx', 'xlsx', 'pptx' => str_starts_with($head, 'PK'),
            'doc', 'xls', 'ppt'    => str_starts_with($head, "\xD0\xCF\x11\xE0"),
            default          => false,
        };
        if (! $ok) {
            return 'Signature berkas tidak valid.';
        }
        if (in_array($ext, ['jpg', 'jpeg', 'png'], true) && @getimagesize($tmp) === false) {
            return 'Berkas gambar rusak atau tidak valid.';
        }

        $sub = date('Y') . DIRECTORY_SEPARATOR . date('m');
        $dir = self::root() . $sub;
        if (! is_dir($dir) && ! mkdir($dir, 0750, true) && ! is_dir($dir)) {
            return 'Folder penyimpanan tidak dapat dibuat.';
        }
        $nama = bin2hex(random_bytes(20));
        $dest = $dir . DIRECTORY_SEPARATOR . $nama;
        if (! @move_uploaded_file($tmp, $dest) && ! @rename($tmp, $dest) && ! @copy($tmp, $dest)) {
            return 'Berkas tidak dapat disimpan.';
        }
        @chmod($dest, 0640);

        return [
            'nama_asli' => self::bersihkanNama($file->getClientName()),
            'path'      => str_replace('\\', '/', $sub) . '/' . $nama,
            'mime'      => $ext === 'jpeg' || $ext === 'jpg' ? 'image/jpeg' : ($ext === 'png' ? 'image/png' : ($ext === 'pdf' ? 'application/pdf' : $mime)),
            'ukuran'    => (int) filesize($dest),
            'hash'      => hash_file('sha256', $dest),
        ];
    }

    public static function bersihkanNama(string $nama): string
    {
        $nama = basename(str_replace('\\', '/', $nama));
        $nama = preg_replace('/[\x00-\x1F\x7F"<>|*?:\\\\\/]/u', '_', $nama) ?? 'berkas';
        return mb_substr($nama, 0, 200) ?: 'berkas';
    }

    /** Path absolut berkas; null jika tidak aman / tidak ada. */
    public static function fullPath(string $relatif): ?string
    {
        if (! preg_match('#^\d{4}/\d{2}/[a-f0-9]{40}$#', $relatif)) {
            return null; // cegah path traversal
        }
        $full = self::root() . str_replace('/', DIRECTORY_SEPARATOR, $relatif);
        $real = realpath($full);
        $root = realpath(self::root());
        if (! $real || ! $root || ! str_starts_with($real, $root . DIRECTORY_SEPARATOR) || ! is_file($real)) {
            return null;
        }
        return $real;
    }

    public static function hapus(string $relatif): void
    {
        $p = self::fullPath($relatif);
        if ($p) {
            @unlink($p);
        }
    }
}
