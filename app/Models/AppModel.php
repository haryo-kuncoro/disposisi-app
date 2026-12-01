<?php

namespace App\Models;

use App\Libraries\Audit;
use CodeIgniter\Model;

/**
 * Model dasar: setiap insert/update/hapus/pulihkan otomatis tercatat di audit_log.
 */
abstract class AppModel extends Model
{
    protected $returnType     = 'array';
    protected $useSoftDeletes = true;
    protected $useTimestamps  = true;
    protected $deletedField   = 'deleted_at';

    /** Nama modul pada audit log. */
    protected string $auditModul = '';
    /** Kolom yang menjadi label ringkas data. */
    protected string $auditLabel = 'id';
    /** Set sementara untuk mengganti nama aksi (mis. 'pulihkan'). */
    public ?string $auditAksi = null;
    /** Nonaktifkan audit otomatis (bila controller mencatat sendiri). */
    public bool $auditSenyap = false;

    protected $allowCallbacks = true;
    protected $afterInsert    = ['auditInsert'];
    protected $beforeUpdate   = ['auditSimpanLama'];
    protected $afterUpdate    = ['auditUpdate'];
    protected $beforeDelete   = ['auditSimpanLamaHapus'];
    protected $afterDelete    = ['auditDelete'];

    private array $lamaCache = [];

    private function modul(): string
    {
        return $this->auditModul ?: $this->table;
    }

    private function label(?array $row, $id): string
    {
        $v = $row[$this->auditLabel] ?? null;
        return ($v !== null && $v !== '' ? (string) $v : '#' . $id);
    }

    protected function auditInsert(array $data): array
    {
        if (! $this->auditSenyap && ! empty($data['result'])) {
            $id  = $data['id'] ?? $this->db->insertID();
            $row = $data['data'] ?? [];
            Audit::log('tambah', $this->modul(), $id, 'Menambah ' . $this->modul() . ': ' . $this->label($row, $id), null, $row);
        }
        return $data;
    }

    private function ambilLama(array $ids): void
    {
        $this->lamaCache = [];
        $ids = array_filter($ids, static fn ($v) => $v !== null && $v !== '');
        if ($ids === []) {
            return;
        }
        $rows = $this->db->table($this->table)->whereIn($this->primaryKey, $ids)->get()->getResultArray();
        foreach ($rows as $r) {
            $this->lamaCache[$r[$this->primaryKey]] = $r;
        }
    }

    protected function auditSimpanLama(array $data): array
    {
        if (! $this->auditSenyap) {
            $this->ambilLama((array) ($data['id'] ?? []));
        }
        return $data;
    }

    protected function auditUpdate(array $data): array
    {
        if ($this->auditSenyap) {
            return $data;
        }
        $baru = $data['data'] ?? [];
        foreach ((array) ($data['id'] ?? []) as $id) {
            $lama = $this->lamaCache[$id] ?? [];
            $diffLama = $diffBaru = [];
            foreach ($baru as $k => $v) {
                if ($k === 'updated_at') {
                    continue;
                }
                if ((string) ($lama[$k] ?? '') !== (string) ($v ?? '')) {
                    $diffLama[$k] = $lama[$k] ?? null;
                    $diffBaru[$k] = $v;
                }
            }
            if ($diffBaru === []) {
                continue;
            }
            $aksi = $this->auditAksi ?? 'ubah';
            $teks = match ($aksi) {
                'pulihkan' => 'Memulihkan ',
                default    => 'Mengubah ',
            };
            Audit::log($aksi, $this->modul(), $id, $teks . $this->modul() . ': ' . $this->label($lama, $id), $diffLama, $diffBaru);
        }
        return $data;
    }

    protected function auditSimpanLamaHapus(array $data): array
    {
        if (! $this->auditSenyap) {
            $this->ambilLama((array) ($data['id'] ?? []));
        }
        return $data;
    }

    protected function auditDelete(array $data): array
    {
        if ($this->auditSenyap) {
            return $data;
        }
        foreach ((array) ($data['id'] ?? []) as $id) {
            $lama = $this->lamaCache[$id] ?? [];
            $permanen = ! empty($data['purge']);
            Audit::log(
                $permanen ? 'hapus_permanen' : 'hapus',
                $this->modul(),
                $id,
                ($permanen ? 'Menghapus permanen ' : 'Memindahkan ke tong sampah ') . $this->modul() . ': ' . $this->label($lama, $id),
                $lama ?: null
            );
        }
        return $data;
    }

    /** Pulihkan data dari tong sampah. */
    public function pulihkan(int $id): bool
    {
        $lama = $this->db->table($this->table)->where($this->primaryKey, $id)->get()->getRowArray();
        if (! $lama || $lama[$this->deletedField] === null) {
            return false;
        }
        $upd = [$this->deletedField => null];
        if ($this->useTimestamps) {
            $upd[$this->updatedField] = date('Y-m-d H:i:s');
        }
        $this->db->table($this->table)->where($this->primaryKey, $id)->update($upd);
        Audit::log('pulihkan', $this->modul(), $id, 'Memulihkan ' . $this->modul() . ': ' . $this->label($lama, $id), [$this->deletedField => $lama[$this->deletedField]]);
        return true;
    }
}
