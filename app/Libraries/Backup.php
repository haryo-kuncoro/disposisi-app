<?php

namespace App\Libraries;

use Config\Database;

/**
 * Backup & restore database (MySQL/MariaDB) murni PHP — tidak butuh mysqldump.
 * File disimpan di WRITEPATH/backups (di luar webroot), satu pernyataan SQL per baris.
 */
class Backup
{
    private const CHUNK = 500;
    private const POLA  = '/^backup-[a-z0-9-]{1,30}-\d{8}-\d{6}-[a-f0-9]{8}\.sql$/';

    public static function dir(): string
    {
        $d = rtrim(WRITEPATH, '/\\') . DIRECTORY_SEPARATOR . 'backups' . DIRECTORY_SEPARATOR;
        if (! is_dir($d)) {
            @mkdir($d, 0750, true);
        }
        return $d;
    }

    public static function didukung(): bool
    {
        return Database::connect()->DBDriver === 'MySQLi';
    }

    /** @return array{nama:string,ukuran:int,tabel:int,baris:int} */
    public static function buat(string $label = 'manual'): array
    {
        if (! self::didukung()) {
            throw new \RuntimeException('Backup hanya mendukung MySQL/MariaDB (driver MySQLi).');
        }
        @set_time_limit(0);
        $db    = Database::connect();
        $label = preg_replace('/[^a-z0-9-]/', '', strtolower($label)) ?: 'manual';
        $nama  = sprintf('backup-%s-%s-%s.sql', substr($label, 0, 30), date('Ymd-His'), bin2hex(random_bytes(4)));
        $path  = self::dir() . $nama;
        $fh    = fopen($path, 'wb');
        if (! $fh) {
            throw new \RuntimeException('File backup tidak dapat dibuat di folder writable/backups.');
        }
        chmod($path, 0640);
        fwrite($fh, "-- Backup database E-Disposisi\n-- Dibuat: " . date('Y-m-d H:i:s') . "\n-- Database: " . $db->getDatabase() . "\n");
        fwrite($fh, "SET NAMES utf8mb4;\nSET FOREIGN_KEY_CHECKS=0;\nSET SQL_MODE='NO_AUTO_VALUE_ON_ZERO';\n");

        $tabel = 0;
        $totalBaris = 0;
        foreach ($db->listTables() as $t) {
            $tabel++;
            $q = '`' . str_replace('`', '``', $t) . '`';
            $create = $db->query("SHOW CREATE TABLE {$q}")->getRowArray();
            $sql = $create['Create Table'] ?? array_values($create)[1] ?? '';
            fwrite($fh, "DROP TABLE IF EXISTS {$q};\n" . str_replace(["\r", "\n"], ' ', $sql) . ";\n");

            $fields = $db->getFieldNames($t);
            $cols   = implode(',', array_map(static fn ($f) => '`' . str_replace('`', '``', $f) . '`', $fields));
            $offset = 0;
            while (true) {
                $rows = $db->table($t)->orderBy($fields[0], 'ASC')->limit(self::CHUNK, $offset)->get()->getResultArray();
                if (! $rows) {
                    break;
                }
                $vals = [];
                foreach ($rows as $r) {
                    $vals[] = '(' . implode(',', array_map(static fn ($v) => $v === null ? 'NULL' : $db->escape((string) $v), $r)) . ')';
                }
                fwrite($fh, "INSERT INTO {$q} ({$cols}) VALUES " . implode(',', $vals) . ";\n");
                $totalBaris += count($rows);
                $offset += self::CHUNK;
                if (count($rows) < self::CHUNK) {
                    break;
                }
            }
        }
        fwrite($fh, "SET FOREIGN_KEY_CHECKS=1;\n-- Selesai\n");
        fclose($fh);

        return ['nama' => $nama, 'ukuran' => (int) filesize($path), 'tabel' => $tabel, 'baris' => $totalBaris];
    }

    /** @return list<array{nama:string,ukuran:int,waktu:int,label:string}> */
    public static function daftar(): array
    {
        $out = [];
        foreach (glob(self::dir() . 'backup-*.sql') ?: [] as $f) {
            $n = basename($f);
            if (! preg_match(self::POLA, $n)) {
                continue;
            }
            preg_match('/^backup-([a-z0-9-]+?)-\d{8}-/', $n, $m);
            $out[] = ['nama' => $n, 'ukuran' => (int) filesize($f), 'waktu' => (int) filemtime($f), 'label' => $m[1] ?? 'manual'];
        }
        usort($out, static fn ($a, $b) => $b['waktu'] <=> $a['waktu']);
        return $out;
    }

    /** Path absolut file backup yang valid, atau null. */
    public static function path(string $nama): ?string
    {
        if (! preg_match(self::POLA, $nama)) {
            return null;
        }
        $p = self::dir() . $nama;
        return is_file($p) ? $p : null;
    }

    public static function hapus(string $nama): bool
    {
        $p = self::path($nama);
        return $p ? @unlink($p) : false;
    }

    /** Pulihkan dari file backup. Otomatis membuat backup pengaman terlebih dulu. */
    public static function pulihkan(string $nama): array
    {
        $p = self::path($nama);
        if (! $p) {
            throw new \RuntimeException('File backup tidak ditemukan.');
        }
        $pengaman = self::buat('sebelum-restore');
        @set_time_limit(0);
        $db = Database::connect();
        $fh = fopen($p, 'rb');
        $n  = 0;
        try {
            while (($line = fgets($fh)) !== false) {
                $line = trim($line);
                if ($line === '' || str_starts_with($line, '--')) {
                    continue;
                }
                $db->simpleQuery($line);
                $n++;
            }
        } finally {
            fclose($fh);
            $db->simpleQuery('SET FOREIGN_KEY_CHECKS=1');
        }
        return ['pernyataan' => $n, 'pengaman' => $pengaman['nama']];
    }
}
