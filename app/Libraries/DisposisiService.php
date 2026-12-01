<?php

namespace App\Libraries;

use App\Models\DisposisiModel;
use App\Models\SuratModel;
use App\Models\UserModel;
use Config\Database;

/**
 * Seluruh alur bisnis disposisi: buat, setujui, tolak, teruskan, selesai, tarik kembali.
 * Semua method mengembalikan [bool sukses, string pesan].
 */
class DisposisiService
{
    private DisposisiModel $dm;
    private SuratModel $sm;

    public function __construct()
    {
        $this->dm = new DisposisiModel();
        $this->sm = new SuratModel();
    }

    /** Validasi daftar penerima: hanya user aktif ber-role admin/operator/pejabat, bukan diri sendiri. */
    private function bersihkanPenerima(array $ids, int $dariId): array
    {
        $ids = array_values(array_unique(array_filter(array_map('intval', $ids), static fn ($v) => $v > 0 && $v !== $dariId)));
        if ($ids === []) {
            return [];
        }
        $rows = (new UserModel())->builder()->select('id')->whereIn('id', $ids)->where('deleted_at', null)
            ->where('is_active', 1)->whereIn('role', ['admin', 'operator', 'pejabat'])->get()->getResultArray();
        return array_map('intval', array_column($rows, 'id'));
    }

    private function dataDasar(array $in): array
    {
        $instruksi = array_values(array_intersect((array) ($in['instruksi'] ?? []), array_keys(daftar_instruksi())));
        $prior = array_key_exists($in['prioritas'] ?? '', DisposisiModel::PRIORITAS) ? $in['prioritas'] : 'normal';
        $batas = $in['batas_waktu'] ?? null;
        if ($batas && ! preg_match('/^\d{4}-\d{2}-\d{2}$/', $batas)) {
            $batas = null;
        }
        return [
            'instruksi_standar' => $instruksi ? json_encode($instruksi) : null,
            'catatan'           => trim((string) ($in['catatan'] ?? '')) ?: null,
            'prioritas'         => $prior,
            'batas_waktu'       => $batas ?: null,
        ];
    }

    private function kirimKe(array $penerima, array $surat, array $dari, array $data, ?int $parentId): int
    {
        $n = 0;
        foreach ($penerima as $uid) {
            // hindari duplikasi: penerima yang masih punya disposisi aktif untuk surat ini
            $ada = $this->dm->builder()->where('surat_id', $surat['id'])->where('kepada_id', $uid)
                ->whereIn('status', ['menunggu', 'disetujui'])->where('deleted_at', null)->countAllResults();
            if ($ada > 0) {
                continue;
            }
            $id = $this->dm->insert($data + [
                'surat_id'  => $surat['id'],
                'parent_id' => $parentId,
                'dari_id'   => $dari['id'],
                'kepada_id' => $uid,
                'status'    => 'menunggu',
            ]);
            $n++;
            Notifier::kirim($uid, 'Disposisi baru', $dari['nama'] . ' mendisposisikan surat: ' . $surat['perihal'], '/disposisi/' . $id);
        }
        return $n;
    }

    public function buat(array $surat, array $dari, array $in): array
    {
        if (! Access::bisaBuatDisposisiAwal($dari) || ! Access::bisaLihatSurat((int) $surat['id'], $dari)) {
            return [false, 'Anda tidak berhak membuat disposisi untuk surat ini.'];
        }
        $penerima = $this->bersihkanPenerima((array) ($in['penerima'] ?? []), (int) $dari['id']);
        if (! $penerima) {
            return [false, 'Pilih minimal satu penerima yang valid.'];
        }
        $data = $this->dataDasar($in);
        $db = Database::connect();
        $db->transStart();
        $n = $this->kirimKe($penerima, $surat, $dari, $data, null);
        $this->sm->hitungUlangStatus((int) $surat['id']);
        $db->transComplete();
        if (! $db->transStatus() || $n === 0) {
            return [false, $n === 0 ? 'Penerima yang dipilih sudah memiliki disposisi aktif untuk surat ini.' : 'Gagal menyimpan disposisi.'];
        }
        Audit::log('disposisi_kirim', 'disposisi', $surat['id'], "Mengirim disposisi surat {$surat['nomor_agenda']} ke {$n} penerima", null, ['penerima' => $penerima] + $data);
        return [true, "Disposisi berhasil dikirim ke {$n} penerima."];
    }

    /** Ambil disposisi yang boleh diputuskan oleh user (penerima, status aktif). */
    private function milikPenerima(int $id, array $user, array $statusBoleh): ?array
    {
        $d = $this->dm->find($id);
        if (! $d || (int) $d['kepada_id'] !== (int) $user['id'] || ! in_array($d['status'], $statusBoleh, true)) {
            return null;
        }
        return $d;
    }

    private function suratDari(array $d): ?array
    {
        return $this->sm->find($d['surat_id']);
    }

    public function setujui(int $id, array $user, ?string $catatan): array
    {
        $d = $this->milikPenerima($id, $user, ['menunggu']);
        if (! $d) {
            return [false, 'Disposisi tidak ditemukan atau sudah diproses.'];
        }
        $surat = $this->suratDari($d);
        $this->dm->update($id, ['status' => 'disetujui', 'keputusan_at' => date('Y-m-d H:i:s'), 'catatan_keputusan' => $catatan ?: null, 'dibaca_at' => $d['dibaca_at'] ?: date('Y-m-d H:i:s')]);
        $this->sm->hitungUlangStatus((int) $d['surat_id']);
        Notifier::kirim((int) $d['dari_id'], 'Disposisi disetujui', $user['nama'] . ' menyetujui disposisi: ' . $surat['perihal'], '/disposisi/' . $id);
        Audit::log('disposisi_setujui', 'disposisi', $id, 'Menyetujui disposisi surat ' . $surat['nomor_agenda'], null, ['catatan' => $catatan]);
        return [true, 'Disposisi disetujui.'];
    }

    public function tolak(int $id, array $user, string $alasan): array
    {
        $d = $this->milikPenerima($id, $user, ['menunggu', 'disetujui']);
        if (! $d) {
            return [false, 'Disposisi tidak ditemukan atau sudah diproses.'];
        }
        if (trim($alasan) === '') {
            return [false, 'Alasan penolakan wajib diisi.'];
        }
        $surat = $this->suratDari($d);
        $this->dm->update($id, ['status' => 'ditolak', 'keputusan_at' => date('Y-m-d H:i:s'), 'catatan_keputusan' => $alasan, 'dibaca_at' => $d['dibaca_at'] ?: date('Y-m-d H:i:s')]);
        $this->sm->hitungUlangStatus((int) $d['surat_id']);
        Notifier::kirim((int) $d['dari_id'], 'Disposisi ditolak', $user['nama'] . ' menolak disposisi: ' . $surat['perihal'], '/disposisi/' . $id);
        Audit::log('disposisi_tolak', 'disposisi', $id, 'Menolak disposisi surat ' . $surat['nomor_agenda'], null, ['alasan' => $alasan]);
        return [true, 'Disposisi ditolak dan pengirim telah diberi tahu.'];
    }

    public function teruskan(int $id, array $user, array $in): array
    {
        $d = $this->milikPenerima($id, $user, ['menunggu', 'disetujui']);
        if (! $d) {
            return [false, 'Disposisi tidak ditemukan atau sudah diproses.'];
        }
        $penerima = $this->bersihkanPenerima((array) ($in['penerima'] ?? []), (int) $user['id']);
        if (! $penerima) {
            return [false, 'Pilih minimal satu penerima yang valid untuk meneruskan disposisi.'];
        }
        $surat = $this->suratDari($d);
        $data  = $this->dataDasar($in);
        $db = Database::connect();
        $db->transStart();
        $n = $this->kirimKe($penerima, $surat, $user, $data, $id);
        if ($n > 0) {
            $this->dm->update($id, [
                'status' => 'diteruskan', 'keputusan_at' => date('Y-m-d H:i:s'),
                'catatan_keputusan' => trim((string) ($in['catatan'] ?? '')) ?: null,
                'dibaca_at' => $d['dibaca_at'] ?: date('Y-m-d H:i:s'),
            ]);
        }
        $this->sm->hitungUlangStatus((int) $d['surat_id']);
        $db->transComplete();
        if (! $db->transStatus() || $n === 0) {
            return [false, 'Penerima yang dipilih sudah memiliki disposisi aktif untuk surat ini.'];
        }
        Notifier::kirim((int) $d['dari_id'], 'Disposisi diteruskan', $user['nama'] . ' meneruskan disposisi: ' . $surat['perihal'], '/disposisi/' . $id);
        Audit::log('disposisi_teruskan', 'disposisi', $id, "Meneruskan disposisi surat {$surat['nomor_agenda']} ke {$n} penerima", null, ['penerima' => $penerima] + $data);
        return [true, "Disposisi diteruskan ke {$n} penerima."];
    }

    public function selesai(int $id, array $user, string $laporan): array
    {
        $d = $this->milikPenerima($id, $user, ['disetujui']);
        if (! $d) {
            return [false, 'Hanya disposisi yang sudah disetujui yang dapat diselesaikan.'];
        }
        $surat = $this->suratDari($d);
        $this->dm->update($id, ['status' => 'selesai', 'selesai_at' => date('Y-m-d H:i:s'), 'laporan' => trim($laporan) ?: null]);
        $this->sm->hitungUlangStatus((int) $d['surat_id']);
        Notifier::kirim((int) $d['dari_id'], 'Disposisi selesai', $user['nama'] . ' telah menyelesaikan: ' . $surat['perihal'], '/disposisi/' . $id);
        Audit::log('disposisi_selesai', 'disposisi', $id, 'Menyelesaikan disposisi surat ' . $surat['nomor_agenda'], null, ['laporan' => $laporan]);
        return [true, 'Disposisi ditandai selesai.'];
    }

    /** Pengirim menarik kembali disposisi yang belum direspon (masuk tong sampah). */
    public function tarik(int $id, array $user): array
    {
        $d = $this->dm->find($id);
        $boleh = $d && $d['status'] === 'menunggu' && ((int) $d['dari_id'] === (int) $user['id'] || $user['role'] === 'superadmin');
        if (! $boleh) {
            return [false, 'Disposisi hanya dapat ditarik oleh pengirim selama belum direspon.'];
        }
        $this->dm->delete($id);
        $this->sm->hitungUlangStatus((int) $d['surat_id']);
        Notifier::kirim((int) $d['kepada_id'], 'Disposisi ditarik', $user['nama'] . ' menarik kembali sebuah disposisi.', null);
        return [true, 'Disposisi ditarik kembali (dapat dipulihkan dari tong sampah).'];
    }
}
