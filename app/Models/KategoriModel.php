<?php

namespace App\Models;

class KategoriModel extends AppModel
{
    protected $table         = 'kategori';
    protected $allowedFields = ['kode', 'nama', 'keterangan'];
    protected string $auditModul = 'kategori';
    protected string $auditLabel = 'nama';
}
