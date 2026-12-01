<?php

use App\Libraries\Auth;

if (! function_exists('auth_user')) {
    function auth_user(): ?array
    {
        return Auth::user();
    }
}

if (! function_exists('has_role')) {
    function has_role(string ...$roles): bool
    {
        return Auth::is(...$roles);
    }
}

if (! function_exists('setting')) {
    /** Ambil pengaturan aplikasi (di-cache per request). */
    function setting(string $key, ?string $default = null): ?string
    {
        static $all = null;
        if ($all === null) {
            $all = [];
            try {
                foreach (db_connect()->table('pengaturan')->get()->getResultArray() as $r) {
                    $all[$r['kunci']] = $r['nilai'];
                }
            } catch (\Throwable $e) {
                // tabel belum ada (sebelum instalasi/migrasi)
            }
        }
        $defaults = [
            'app_nama'        => 'E-Disposisi',
            'instansi_nama'   => 'Nama Instansi Anda',
            'instansi_alamat' => 'Alamat instansi',
            'instansi_telp'   => '',
            'prefix_agenda'   => 'AG',
            'max_upload_mb'   => '10',
            'logo'            => '',
        ];
        return $all[$key] ?? $defaults[$key] ?? $default;
    }
}

if (! function_exists('tgl')) {
    function tgl(?string $date, bool $waktu = false): string
    {
        if (! $date || str_starts_with($date, '0000')) {
            return '-';
        }
        $bulan = ['', 'Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
        $t = strtotime($date);
        if (! $t) {
            return '-';
        }
        $out = date('j', $t) . ' ' . $bulan[(int) date('n', $t)] . ' ' . date('Y', $t);
        return $waktu ? $out . ', ' . date('H:i', $t) : $out;
    }
}

if (! function_exists('tgl_panjang')) {
    function tgl_panjang(?string $date): string
    {
        if (! $date) {
            return '-';
        }
        $bulan = ['', 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
        $t = strtotime($date);
        return date('j', $t) . ' ' . $bulan[(int) date('n', $t)] . ' ' . date('Y', $t);
    }
}

if (! function_exists('waktu_lalu')) {
    function waktu_lalu(?string $date): string
    {
        if (! $date) {
            return '-';
        }
        $d = time() - strtotime($date);
        if ($d < 60) return 'baru saja';
        if ($d < 3600) return floor($d / 60) . ' menit lalu';
        if ($d < 86400) return floor($d / 3600) . ' jam lalu';
        if ($d < 604800) return floor($d / 86400) . ' hari lalu';
        return tgl($date);
    }
}

if (! function_exists('ukuran_file')) {
    function ukuran_file(int|string|null $bytes): string
    {
        $b = (float) $bytes;
        foreach (['B', 'KB', 'MB', 'GB'] as $u) {
            if ($b < 1024 || $u === 'GB') {
                return ($u === 'B' ? (int) $b : number_format($b, 1, ',', '.')) . ' ' . $u;
            }
            $b /= 1024;
        }
        return '-';
    }
}

if (! function_exists('role_label')) {
    function role_label(?string $role): string
    {
        return Auth::ROLES[$role] ?? (string) $role;
    }
}

if (! function_exists('badge')) {
    /** Badge berwarna dari peta label. */
    function badge(string $value, string $type): string
    {
        $maps = [
            'status_surat' => [
                'baru'    => ['Baru', 'info'],
                'proses'  => ['Diproses', 'warning'],
                'selesai' => ['Selesai', 'success'],
                'ditolak' => ['Ditolak', 'danger'],
            ],
            'status_disposisi' => [
                'menunggu'   => ['Menunggu', 'warning'],
                'disetujui'  => ['Disetujui', 'primary'],
                'ditolak'    => ['Ditolak', 'danger'],
                'diteruskan' => ['Diteruskan', 'info'],
                'selesai'    => ['Selesai', 'success'],
            ],
            'prioritas' => [
                'rendah' => ['Rendah', 'secondary'],
                'normal' => ['Normal', 'navy'],
                'tinggi' => ['Tinggi', 'orange'],
                'segera' => ['Segera', 'danger'],
            ],
            'sifat' => [
                'biasa'   => ['Biasa', 'secondary'],
                'penting' => ['Penting', 'navy'],
                'segera'  => ['Segera', 'orange'],
                'rahasia' => ['Rahasia', 'danger'],
            ],
            'role' => [
                'superadmin' => ['Super Admin', 'danger'],
                'admin'      => ['Admin', 'navy'],
                'operator'   => ['Operator', 'orange'],
                'pejabat'    => ['Pejabat', 'primary'],
            ],
        ];
        [$label, $color] = $maps[$type][$value] ?? [ucfirst($value), 'secondary'];
        return '<span class="badge badge-' . $color . '">' . esc($label) . '</span>';
    }
}

if (! function_exists('daftar_instruksi')) {
    /** Instruksi standar pada lembar disposisi. */
    function daftar_instruksi(): array
    {
        return [
            'untuk_diketahui'   => 'Untuk diketahui',
            'tindak_lanjuti'    => 'Segera tindak lanjuti',
            'pelajari_telaah'   => 'Pelajari / telaah',
            'wakili_hadir'      => 'Wakili / hadiri',
            'koordinasikan'     => 'Koordinasikan',
            'siapkan_jawaban'   => 'Siapkan jawaban / konsep surat',
            'laporkan_hasil'    => 'Laporkan hasilnya',
            'arsipkan'          => 'Arsipkan',
            'selesaikan_proses' => 'Selesaikan sesuai ketentuan',
        ];
    }
}

if (! function_exists('is_terlambat')) {
    function is_terlambat(?string $batas, string $status): bool
    {
        return $batas && in_array($status, ['menunggu', 'disetujui'], true) && $batas < date('Y-m-d');
    }
}

if (! function_exists('csv_aman')) {
    /** Cegah CSV/formula injection pada ekspor. */
    function csv_aman(mixed $v): string
    {
        $v = (string) $v;
        return ($v !== '' && in_array($v[0], ['=', '+', '-', '@', "\t", "\r"], true)) ? "'" . $v : $v;
    }
}

if (! function_exists('q_param')) {
    function q_param(string $key, ?string $default = ''): string
    {
        return trim((string) (service('request')->getGet($key) ?? $default));
    }
}

if (! function_exists('menu_active')) {
    function menu_active(string ...$prefixes): string
    {
        $path = trim((string) service('request')->getUri()->getPath(), '/');
        foreach ($prefixes as $p) {
            if ($path === $p || str_starts_with($path, $p . '/')) {
                return 'active';
            }
        }
        return '';
    }
}
