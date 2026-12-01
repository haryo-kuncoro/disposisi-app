<?= $this->extend('layouts/main') ?>
<?= $this->section('title') ?>Detail Disposisi<?= $this->endSection() ?>
<?= $this->section('content') ?>
<?php
$ins = array_map(fn ($k) => daftar_instruksi()[$k] ?? $k, (array) json_decode((string) $d['instruksi_standar'], true));
$late = is_terlambat($d['batas_waktu'], $d['status']);
$act = site_url('disposisi/' . $d['id']);
?>
<div class="d-flex flex-wrap align-items-start gap-2 mb-3">
    <div>
        <a href="<?= site_url('disposisi') ?>" class="small"><i class="bi bi-arrow-left"></i> Disposisi</a>
        <h1 class="page-title mt-1"><?= esc($d['perihal']) ?></h1>
        <p class="page-sub"><?= esc($d['nomor_agenda']) ?> · <?= badge($d['status'], 'status_disposisi') ?> <?= badge($d['prioritas'], 'prioritas') ?>
            <?php if ($late): ?><span class="badge badge-danger"><i class="bi bi-alarm"></i> Terlambat</span><?php endif ?></p>
    </div>
    <div class="ms-auto d-flex flex-wrap gap-2">
        <?php if ($bisaLihatSurat): ?><a class="btn btn-soft" href="<?= site_url('surat/' . $d['surat_id']) ?>"><i class="bi bi-envelope-open me-1"></i> Lihat Surat &amp; Berkas</a><?php endif ?>
        <?php if ($bisaTarik): ?>
        <form method="post" action="<?= $act ?>/tarik" data-swal data-danger="1" data-icon="warning" data-title="Tarik kembali disposisi?" data-text="Penerima belum merespon. Disposisi dipindahkan ke tong sampah." data-confirm-text="Ya, tarik"><?= csrf_field() ?>
            <button class="btn btn-soft text-danger"><i class="bi bi-arrow-counterclockwise me-1"></i> Tarik Kembali</button></form>
        <?php endif ?>
    </div>
</div>

<?php if ($bisaPutuskan): ?>
<div class="panel mb-3" style="border-left:4px solid var(--orange)">
    <div class="panel-body d-flex flex-wrap align-items-center gap-3">
        <div class="flex-grow-1"><div class="fw-600 text-navy"><i class="bi bi-lightning-charge-fill text-orange"></i> Tindakan Anda</div>
            <div class="small text-muted"><?= $d['status'] === 'menunggu' ? 'Setujui, tolak, atau teruskan disposisi ini ke penerima lain.' : 'Disposisi telah disetujui. Teruskan bila perlu, atau tandai selesai setelah ditindaklanjuti.' ?></div></div>
        <div class="d-flex flex-wrap gap-2">
            <?php if ($d['status'] === 'menunggu'): ?>
            <form method="post" action="<?= $act ?>/setujui" data-swal data-icon="question" data-title="Setujui disposisi ini?" data-confirm-text="Ya, setujui"
                  data-input="textarea" data-input-label="Catatan (opsional)" data-input-placeholder="Tambahkan catatan persetujuan…" data-input-target="catatan"><?= csrf_field() ?>
                <input type="hidden" name="catatan" value=""><button class="btn btn-navy"><i class="bi bi-check-circle me-1"></i> Setujui</button></form>
            <?php else: ?>
            <form method="post" action="<?= $act ?>/selesai" data-swal data-icon="success" data-title="Tandai selesai?" data-confirm-text="Ya, selesai"
                  data-input="textarea" data-input-label="Laporan tindak lanjut (opsional)" data-input-placeholder="Ringkas hasil tindak lanjut…" data-input-target="catatan"><?= csrf_field() ?>
                <input type="hidden" name="catatan" value=""><button class="btn btn-navy"><i class="bi bi-check2-all me-1"></i> Tandai Selesai</button></form>
            <?php endif ?>
            <button class="btn btn-orange" data-bs-toggle="modal" data-bs-target="#modalTeruskan"><i class="bi bi-share me-1"></i> Teruskan</button>
            <form method="post" action="<?= $act ?>/tolak" data-swal data-danger="1" data-icon="warning" data-title="Tolak disposisi ini?" data-confirm-text="Ya, tolak"
                  data-input="textarea" data-input-label="Alasan penolakan (wajib)" data-input-placeholder="Jelaskan alasan penolakan…" data-input-required="1" data-input-target="catatan"><?= csrf_field() ?>
                <input type="hidden" name="catatan" value=""><button class="btn btn-outline-danger"><i class="bi bi-x-circle me-1"></i> Tolak</button></form>
        </div>
    </div>
</div>
<?php endif ?>

<div class="row g-3">
    <div class="col-lg-7">
        <div class="panel mb-3">
            <div class="panel-head"><h6><i class="bi bi-send text-orange me-1"></i> Rincian Disposisi</h6></div>
            <div class="panel-body"><dl class="kv">
                <dt>Dari</dt><dd><?= esc($d['dari_nama']) ?><div class="small text-muted"><?= esc($d['dari_jabatan']) ?></div></dd>
                <dt>Kepada</dt><dd><?= esc($d['kepada_nama']) ?><div class="small text-muted"><?= esc($d['kepada_jabatan']) ?></div></dd>
                <dt>Dikirim</dt><dd><?= tgl($d['created_at'], true) ?></dd>
                <dt>Dibaca</dt><dd><?= $d['dibaca_at'] ? tgl($d['dibaca_at'], true) : '<span class="text-muted">Belum dibaca</span>' ?></dd>
                <dt>Batas Waktu</dt><dd><?= tgl($d['batas_waktu']) ?></dd>
                <dt>Instruksi</dt><dd><?= $ins ? '<ul class="mb-0 ps-3"><li>' . implode('</li><li>', array_map('esc', $ins)) . '</li></ul>' : '-' ?></dd>
                <dt>Catatan Pengirim</dt><dd><?= $d['catatan'] ? nl2br(esc($d['catatan'])) : '-' ?></dd>
                <?php if ($d['keputusan_at']): ?><dt>Keputusan</dt><dd><?= badge($d['status'], 'status_disposisi') ?> <span class="text-muted small"><?= tgl($d['keputusan_at'], true) ?></span>
                    <?php if ($d['catatan_keputusan']): ?><div class="mt-1"><?= nl2br(esc($d['catatan_keputusan'])) ?></div><?php endif ?></dd><?php endif ?>
                <?php if ($d['selesai_at']): ?><dt>Selesai</dt><dd><?= tgl($d['selesai_at'], true) ?><?php if ($d['laporan']): ?><div class="mt-1"><?= nl2br(esc($d['laporan'])) ?></div><?php endif ?></dd><?php endif ?>
            </dl></div>
        </div>
        <div class="panel">
            <div class="panel-head"><h6><i class="bi bi-envelope-paper text-orange me-1"></i> Surat</h6></div>
            <div class="panel-body"><dl class="kv">
                <dt>Nomor Surat</dt><dd><?= esc($surat['nomor_surat']) ?></dd>
                <dt>Asal</dt><dd><?= esc($surat['asal_surat']) ?></dd>
                <dt>Tgl. Surat</dt><dd><?= tgl_panjang($surat['tanggal_surat']) ?></dd>
                <dt>Sifat</dt><dd><?= badge($surat['sifat'], 'sifat') ?></dd>
                <dt>Ringkasan</dt><dd><?= $surat['ringkasan'] ? nl2br(esc($surat['ringkasan'])) : '-' ?></dd>
                <dt>Berkas</dt><dd>
                    <?php foreach ($lampiran as $l): ?>
                    <div class="mb-1"><i class="bi bi-paperclip"></i> <?= esc($l['nama_asli']) ?> <span class="text-muted small">(<?= ukuran_file($l['ukuran']) ?>)</span>
                        <?php if (in_array($l['mime'], ['application/pdf', 'image/jpeg', 'image/png'], true)): ?><a class="ms-1" target="_blank" rel="noopener" href="<?= site_url('lampiran/' . $l['id'] . '/lihat') ?>">lihat</a><?php endif ?>
                        <a class="ms-1" href="<?= site_url('lampiran/' . $l['id'] . '/unduh') ?>">unduh</a></div>
                    <?php endforeach ?><?= $lampiran ? '' : '-' ?></dd>
            </dl></div>
        </div>
    </div>
    <div class="col-lg-5">
        <div class="panel">
            <div class="panel-head"><h6><i class="bi bi-diagram-3 text-orange me-1"></i> Riwayat &amp; Alur</h6></div>
            <div class="panel-body"><ul class="timeline">
                <?php foreach ($riwayat as $r): ?>
                <li>
                    <span class="tl-dot <?= esc($r['status'], 'attr') ?>"><i class="bi bi-<?= ['menunggu' => 'hourglass', 'disetujui' => 'check', 'ditolak' => 'x', 'diteruskan' => 'arrow-right', 'selesai' => 'check2-all'][$r['status']] ?? 'dot' ?>"></i></span>
                    <div><?= (int) $r['id'] === (int) $d['id'] ? '<b>' : '<a class="table-link" href="' . site_url('disposisi/' . $r['id']) . '">' ?><?= esc($r['dari_nama']) ?> → <?= esc($r['kepada_nama']) ?><?= (int) $r['id'] === (int) $d['id'] ? '</b>' : '</a>' ?>
                        <?= badge($r['status'], 'status_disposisi') ?></div>
                    <div class="small text-muted"><?= tgl($r['created_at'], true) ?><?= $r['parent_id'] ? ' · diteruskan' : '' ?></div>
                    <?php if ($r['catatan_keputusan']): ?><div class="small mt-1"><i class="bi bi-chat-left-text text-orange"></i> <?= esc($r['catatan_keputusan']) ?></div><?php endif ?>
                </li>
                <?php endforeach ?></ul></div>
        </div>
    </div>
</div>

<?php if ($bisaPutuskan): ?>
<div class="modal fade" id="modalTeruskan" tabindex="-1" aria-hidden="true"><div class="modal-dialog modal-lg modal-dialog-scrollable"><div class="modal-content">
    <form method="post" action="<?= $act ?>/teruskan" data-swal data-icon="question" data-title="Teruskan disposisi?" data-text="Disposisi Anda akan berstatus 'Diteruskan' dan penerima baru mendapat notifikasi." data-confirm-text="Ya, teruskan">
        <?= csrf_field() ?>
        <div class="modal-header"><h5 class="modal-title text-navy fw-bold"><i class="bi bi-share text-orange me-1"></i> Teruskan Disposisi</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
        <div class="modal-body"><?= view('disposisi/_fields', ['penerima' => $penerima, 'p' => 'fwd']) ?></div>
        <div class="modal-footer"><button type="button" class="btn btn-soft" data-bs-dismiss="modal">Batal</button><button class="btn btn-orange" type="submit"><i class="bi bi-share me-1"></i> Teruskan</button></div>
    </form></div></div></div>
<?php endif ?>
<?= $this->endSection() ?>
