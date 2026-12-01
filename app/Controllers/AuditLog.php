<?php

namespace App\Controllers;

use App\Libraries\Audit;
use Config\Database;

class AuditLog extends BaseController
{
    protected int $perPage = 20;

    private function query(array $f)
    {
        $b = Database::connect()->table('audit_log');
        if ($f['q'] !== '') {
            $b->groupStart()->like('deskripsi', $f['q'])->orLike('username', $f['q'])->orLike('ip', $f['q'])->orLike('target_id', $f['q'])->groupEnd();
        }
        foreach (['modul', 'aksi', 'role'] as $k) {
            if ($f[$k] !== '') {
                $b->where($k, $f[$k]);
            }
        }
        if ($f['user'] !== '') {
            $b->where('username', $f['user']);
        }
        if ($f['dari'] !== '') {
            $b->where('created_at >=', $f['dari'] . ' 00:00:00');
        }
        if ($f['sampai'] !== '') {
            $b->where('created_at <=', $f['sampai'] . ' 23:59:59');
        }
        return $b->orderBy('id', 'DESC');
    }

    private function filter(): array
    {
        return [
            'q' => q_param('q'), 'modul' => q_param('modul'), 'aksi' => q_param('aksi'), 'role' => q_param('role'),
            'user' => q_param('user'), 'dari' => q_param('dari'), 'sampai' => q_param('sampai'),
        ];
    }

    public function index()
    {
        $f = $this->filter();
        [$rows, $pager, $total] = $this->paginasi($this->query($f));
        $db = Database::connect();
        return view('audit/index', [
            'rows' => $rows, 'pager' => $pager, 'total' => $total, 'f' => $f,
            'modulList' => array_column($db->table('audit_log')->select('modul')->distinct()->orderBy('modul')->get()->getResultArray(), 'modul'),
            'aksiList'  => array_column($db->table('audit_log')->select('aksi')->distinct()->orderBy('aksi')->get()->getResultArray(), 'aksi'),
        ]);
    }

    public function ekspor()
    {
        $rows = $this->query($this->filter())->limit(10000)->get()->getResultArray();
        Audit::log('ekspor', 'audit_log', null, 'Mengekspor audit log (' . count($rows) . ' baris)');
        $fh = fopen('php://temp', 'w+');
        fwrite($fh, "\xEF\xBB\xBF");
        fputcsv($fh, ['Waktu', 'User', 'Role', 'Aksi', 'Modul', 'Target', 'Deskripsi', 'IP', 'Metode', 'URL']);
        foreach ($rows as $r) {
            fputcsv($fh, array_map('csv_aman', [$r['created_at'], $r['username'], $r['role'], $r['aksi'], $r['modul'], $r['target_id'], $r['deskripsi'], $r['ip'], $r['method'], $r['url']]));
        }
        rewind($fh);
        $csv = stream_get_contents($fh);
        fclose($fh);
        return $this->response->download('audit-log-' . date('Ymd-His') . '.csv', $csv)->setContentType('text/csv');
    }
}
