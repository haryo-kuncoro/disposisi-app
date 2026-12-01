<?php

namespace App\Controllers;

use App\Libraries\Access;
use App\Libraries\Migrator;
use App\Models\DisposisiModel;
use App\Models\SuratModel;
use Config\Database;

class Dashboard extends BaseController
{
    public function index()
    {
        $u   = $this->user();
        $uid = (int) $u['id'];
        $db  = Database::connect();
        $dm  = new DisposisiModel();
        $sm  = new SuratModel();
        $hari = date('Y-m-d');

        $kartu = [
            'menunggu'  => $dm->dasar()->where('d.kepada_id', $uid)->where('d.status', 'menunggu')->countAllResults(),
            'berjalan'  => $dm->dasar()->where('d.kepada_id', $uid)->where('d.status', 'disetujui')->countAllResults(),
            'terlambat' => $dm->dasar()->where('d.kepada_id', $uid)->whereIn('d.status', ['menunggu', 'disetujui'])->where('d.batas_waktu <', $hari)->countAllResults(),
            'selesai'   => $dm->dasar()->where('d.kepada_id', $uid)->where('d.status', 'selesai')->where('d.selesai_at >=', date('Y-m-01'))->countAllResults(),
        ];

        // statistik surat (sesuai hak akses)
        $stat = ['total' => 0, 'baru' => 0, 'proses' => 0, 'selesai' => 0, 'ditolak' => 0];
        $b = $db->table('surat s')->select('s.status, COUNT(*) AS n')->where('s.deleted_at', null);
        Access::batasiSurat($b, $u, 's');
        foreach ($b->groupBy('s.status')->get()->getResultArray() as $r) {
            $stat[$r['status']] = (int) $r['n'];
            $stat['total'] += (int) $r['n'];
        }

        // grafik 6 bulan terakhir (portabel: SUBSTR)
        $awal = date('Y-m-01', strtotime('-5 months'));
        $b = $db->table('surat s')->select('SUBSTR(s.tanggal_terima, 1, 7) AS bln, COUNT(*) AS n', false)
            ->where('s.deleted_at', null)->where('s.tanggal_terima >=', $awal);
        Access::batasiSurat($b, $u, 's');
        $perBulan = array_column($b->groupBy('bln')->get()->getResultArray(), 'n', 'bln');
        $grafik = [];
        for ($i = 5; $i >= 0; $i--) {
            $k = date('Y-m', strtotime("-$i months", strtotime(date('Y-m-01'))));
            $grafik[] = ['label' => date('M', strtotime($k . '-01')), 'n' => (int) ($perBulan[$k] ?? 0)];
        }

        $menungguSaya = $dm->dasar()->where('d.kepada_id', $uid)->whereIn('d.status', ['menunggu', 'disetujui'])
            ->orderBy('d.created_at', 'DESC')->limit(6)->get()->getResultArray();

        $suratBaru = $sm->daftarUntuk($u)->orderBy('s.id', 'DESC')->limit(6)->get()->getResultArray();

        $aktivitas = [];
        if (Access::bisaBuatDisposisiAwal($u) && $u['role'] !== 'operator') {
            $aktivitas = $db->table('audit_log')->orderBy('id', 'DESC')->limit(6)->get()->getResultArray();
        }

        $tertunda = $u['role'] === 'superadmin' ? Migrator::jumlahTertunda() : 0;

        return view('dashboard/index', compact('kartu', 'stat', 'grafik', 'menungguSaya', 'suratBaru', 'aktivitas', 'tertunda'));
    }
}
