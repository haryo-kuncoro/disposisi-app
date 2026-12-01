<?php

namespace App\Models;

class UserModel extends AppModel
{
    protected $table      = 'users';
    protected $primaryKey = 'id';
    protected $allowedFields = [
        'nama', 'username', 'email', 'password', 'role', 'jabatan', 'nip', 'unit_kerja', 'telepon',
        'is_active', 'must_change_password', 'failed_attempts', 'locked_until', 'last_login', 'last_ip',
    ];
    protected string $auditModul = 'pengguna';
    protected string $auditLabel = 'username';

    /** Daftar penerima disposisi yang aktif (kecuali diri sendiri). */
    public function penerima(int $exceptId = 0): array
    {
        $b = $this->builder()->select('id, nama, jabatan, role, unit_kerja')
            ->where('deleted_at', null)->where('is_active', 1)
            ->whereIn('role', ['admin', 'operator', 'pejabat']);
        if ($exceptId) {
            $b->where('id !=', $exceptId);
        }
        return $b->orderBy('role', 'ASC')->orderBy('nama', 'ASC')->get()->getResultArray();
    }
}
