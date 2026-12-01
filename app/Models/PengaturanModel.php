<?php

namespace App\Models;

class PengaturanModel extends AppModel
{
    protected $table         = 'pengaturan';
    protected $allowedFields = ['kunci', 'nilai'];
    protected $useSoftDeletes = false;
    protected $createdField   = '';
    protected string $auditModul = 'pengaturan';
    protected string $auditLabel = 'kunci';

    public function simpan(string $kunci, ?string $nilai): void
    {
        $row = $this->where('kunci', $kunci)->first();
        if ($row) {
            $this->update($row['id'], ['nilai' => $nilai]);
        } else {
            $this->insert(['kunci' => $kunci, 'nilai' => $nilai]);
        }
    }
}
