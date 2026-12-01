<?php

namespace App\Libraries;

/**
 * Pembungkus MigrationRunner agar migrasi dapat dijalankan dari browser.
 */
class Migrator
{
    /** @return list<array{version:string,nama:string,status:string,batch:?int,waktu:?string}> */
    public static function status(): array
    {
        $runner  = service('migrations');
        $files   = $runner->findMigrations();
        $history = [];
        foreach ($runner->getHistory() as $h) {
            $history[(string) $h->version] = $h;
        }
        $out = [];
        foreach ($files as $m) {
            $h = $history[(string) $m->version] ?? null;
            $out[] = [
                'version' => (string) $m->version,
                'nama'    => (string) $m->name,
                'status'  => $h ? 'selesai' : 'tertunda',
                'batch'   => $h ? (int) $h->batch : null,
                'waktu'   => $h ? date('Y-m-d H:i:s', (int) $h->time) : null,
            ];
        }
        usort($out, static fn ($a, $b) => strcmp($a['version'], $b['version']));
        return $out;
    }

    public static function jumlahTertunda(): int
    {
        try {
            return count(array_filter(self::status(), static fn ($r) => $r['status'] === 'tertunda'));
        } catch (\Throwable $e) {
            return 0;
        }
    }

    /** Jalankan semua migrasi tertunda. Opsional backup otomatis lebih dulu. */
    public static function jalankan(bool $backup = true): array
    {
        $info = '';
        try {
            $tertunda = self::jumlahTertunda();
            if ($tertunda === 0) {
                return [true, 'Database sudah menggunakan skema terbaru.'];
            }
            if ($backup && Backup::didukung() && db_connect()->tableExists('users')) {
                $b = Backup::buat('sebelum-migrasi');
                $info = ' Backup otomatis: ' . $b['nama'] . '.';
            }
            $runner = service('migrations');
            $runner->setNamespace('App');
            $runner->latest();
            return [true, $tertunda . ' migrasi berhasil dijalankan.' . $info];
        } catch (\Throwable $e) {
            log_message('error', 'Migrasi gagal: ' . $e->getMessage());
            return [false, $e->getMessage()];
        }
    }
}
