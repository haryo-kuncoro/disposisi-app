<?php

namespace App\Controllers;

use App\Libraries\Access;
use App\Libraries\Audit;
use App\Models\DisposisiModel;
use Config\Database;

class Laporan extends BaseController
{
    protected int $perPage = 15;

    private function filter(): array
    {
        $dari = q_param('dari', date('Y-m-01'));
        $sampai = q_param('sampai', date('Y-m-d'));
        return [
            'dari'   => preg_match('/^\d{4}-\d{2}-\d{2}$/', $dari) ? $dari : date('Y-m-01'),
            'sampai' => preg_match('/^\d{4}-\d{2}-\d{2}$/', $sampai) ? $sampai : date('Y-m-d'),
            'status' => q_param('status'),
        ];
    }

    private function builder(array $f, bool $lengkap = true)
    {
        $b = (new DisposisiModel())->dasar($lengkap)
            ->where('d.created_at >=', $f['dari'] . ' 00:00:00')->where('d.created_at <=', $f['sampai'] . ' 23:59:59');
        Access::batasiSurat($b, $this->user(), 's');
        if (array_key_exists($f['status'], DisposisiModel::STATUS)) {
            $b->where('d.status', $f['status']);
        }
        return $b;
    }

    public function index()
    {
        $f = $this->filter();
        $ringkas = [];
        $r = $this->builder($f, false)->select('d.status AS st, COUNT(*) AS n', false)->groupBy('d.status')->get()->getResultArray();
        foreach ($r as $x) {
            $ringkas[$x['st']] = (int) $x['n'];
        }
        $terlambat = $this->builder($f, false)->whereIn('d.status', ['menunggu', 'disetujui'])->where('d.batas_waktu <', date('Y-m-d'))->countAllResults();
        $teratas = $this->builder($f, false)->select('kp.nama AS nama_penerima, COUNT(*) AS jml, SUM(CASE WHEN d.status = \'selesai\' THEN 1 ELSE 0 END) AS tuntas', false)
            ->groupBy('d.kepada_id, kp.nama')->orderBy('jml', 'DESC')->limit(8)->get()->getResultArray();

        [$rows, $pager, $total] = $this->paginasi($this->builder($f)->orderBy('d.id', 'DESC'));
        return view('laporan/index', compact('f', 'ringkas', 'terlambat', 'teratas', 'rows', 'pager', 'total'));
    }

    public function ekspor()
    {
        $f = $this->filter();
        $rows = $this->builder($f)->orderBy('d.id', 'DESC')->limit(10000)->get()->getResultArray();
        Audit::log('ekspor', 'laporan', null, 'Mengekspor laporan disposisi ' . $f['dari'] . ' s/d ' . $f['sampai']);
        $fh = fopen('php://temp', 'w+');
        fwrite($fh, "\xEF\xBB\xBF");
        fputcsv($fh, ['Tanggal', 'No. Agenda', 'No. Surat', 'Perihal', 'Asal', 'Dari', 'Kepada', 'Prioritas', 'Batas Waktu', 'Status', 'Catatan Keputusan', 'Selesai']);
        foreach ($rows as $r) {
            fputcsv($fh, array_map('csv_aman', [$r['created_at'], $r['nomor_agenda'], $r['nomor_surat'], $r['perihal'], $r['asal_surat'], $r['dari_nama'], $r['kepada_nama'], $r['prioritas'], $r['batas_waktu'], $r['status'], $r['catatan_keputusan'], $r['selesai_at']]));
        }
        rewind($fh);
        $csv = stream_get_contents($fh);
        fclose($fh);
        return $this->response->download('laporan-disposisi-' . date('Ymd-His') . '.csv', $csv)->setContentType('text/csv');
    }
}
