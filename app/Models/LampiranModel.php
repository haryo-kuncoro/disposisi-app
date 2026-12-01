<?php

namespace App\Models;

class LampiranModel extends AppModel
{
    protected $table         = 'lampiran';
    protected $allowedFields = ['surat_id', 'nama_asli', 'path', 'mime', 'ukuran', 'hash', 'uploaded_by'];
    protected string $auditModul = 'lampiran';
    protected string $auditLabel = 'nama_asli';
}
