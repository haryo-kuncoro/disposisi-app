<?= $this->extend('layouts/main') ?>
<?= $this->section('title') ?>Detail Surat<?= $this->endSection() ?>
<?= $this->section('content') ?>
<?php
$maxMb = (int) setting('max_upload_mb', '10');
$ikon = static function (string $mime): array {
    return match (true) {
        $mime === 'application/pdf' => ['pdf', 'file-earmark-pdf'],
        str_starts_with($mime, 'image/') => ['img', 'file-earmark-image'],
        str_contains($mime, 'word') || str_contains($mime, 'msword') => ['doc', 'file-earmark-word'],
        str_contains($mime, 'sheet') || str_contains($mime, 'excel') => ['xls', 'file-earmark-excel'],
        str_contains($mime, 'presentation') || str_contains($mime, 'powerpoint') => ['ppt', 'file-earmark-ppt'],
        default => ['', 'file-earmark'],
    };
};
?>
<div class="d-flex flex-wrap align-items-start gap-2 mb-3">
    <div>
        <a href="<?= site_url('surat') ?>" class="small"><i class="bi bi-arrow-left"></i> Surat Masuk</a>
        <h1 class="page-title mt-1"><?= esc($surat['perihal']) ?></h1>
        <p class="page-sub"><?= esc($surat['nomor_agenda']) ?> · <?= badge($surat['status'], 'status_surat') ?> <?= badge($surat['sifat'], 'sifat') ?></p>
    </div>
    <div class="ms-auto d-flex flex-wrap gap-2">
        <a href="<?= site_url('surat/' . $surat['id'] . '/cetak') ?>" target="_blank" rel="noopener" class="btn btn-soft"><i class="bi bi-printer me-1"></i> Lembar Disposisi</a>
        <?php if ($bisaKelola): ?>
        <a href="<?= site_url('surat/' . $surat['id'] . '/ubah') ?>" class="btn btn-soft"><i class="bi bi-pencil me-1"></i> Ubah</a>
        <form method="post" action="<?= site_url('surat/' . $surat['id'] . '/hapus') ?>" data-swal data-danger="1" data-icon="warning" data-title="Hapus surat ini?"
              data-text="Surat dipindahkan ke tong sampah dan masih dapat dipulihkan." data-confirm-text="Ya, hapus"><?= csrf_field() ?>
            <button class="btn btn-soft text-danger"><i class="bi bi-trash3 me-1"></i> Hapus</button></form>
        <?php endif ?>
        <?php if ($bisaBuat): ?>
        <button class="btn btn-orange" data-bs-toggle="modal" data-bs-target="#modalBuat"><i class="bi bi-send-plus me-1"></i> Buat Disposisi</button>
        <?php endif ?>
    </div>
</div>

<div class="row g-3">
    <div class="col-lg-7">
        <div class="panel mb-3">
            <div class="panel-head"><h6><i class="bi bi-info-circle text-orange me-1"></i> Informasi Surat</h6></div>
            <div class="panel-body"><dl class="kv">
                <dt>Nomor Surat</dt><dd><?= esc($surat['nomor_surat']) ?></dd>
                <dt>Asal / Pengirim</dt><dd><?= esc($surat['asal_surat']) ?></dd>
                <dt>Tanggal Surat</dt><dd><?= tgl_panjang($surat['tanggal_surat']) ?></dd>
                <dt>Tanggal Diterima</dt><dd><?= tgl_panjang($surat['tanggal_terima']) ?></dd>
                <dt>Kategori</dt><dd><?= esc($kategori['nama'] ?? '-') ?></dd>
                <dt>Dicatat oleh</dt><dd><?= esc($pembuat['nama'] ?? '-') ?> <span class="text-muted small">· <?= tgl($surat['created_at'], true) ?></span></dd>
                <dt>Ringkasan</dt><dd><?= $surat['ringkasan'] ? nl2br(esc($surat['ringkasan'])) : '<span class="text-muted">-</span>' ?></dd>
            </dl></div>
        </div>

        <div class="panel" id="lampiran">
            <div class="panel-head"><h6><i class="bi bi-paperclip text-orange me-1"></i> Lampiran &amp; Berkas (<?= count($lampiran) ?>)</h6></div>
            <div class="panel-body d-grid gap-2">
                <?php if (! $lampiran): ?><div class="text-muted">Belum ada lampiran.</div><?php endif ?>
                <?php foreach ($lampiran as $l): [$cls, $ic] = $ikon($l['mime']); ?>
                <div class="file-item">
                    <span class="file-ico <?= $cls ?>"><i class="bi bi-<?= $ic ?>"></i></span>
                    <div class="flex-grow-1" style="min-width:0"><div class="fw-600 text-truncate"><?= esc($l['nama_asli']) ?></div>
                        <div class="small text-muted"><?= ukuran_file($l['ukuran']) ?> · <?= tgl($l['created_at'], true) ?></div></div>
                    <?php if (in_array($l['mime'], ['application/pdf', 'image/jpeg', 'image/png'], true)): ?>
                    <a class="btn btn-soft btn-icon" target="_blank" rel="noopener" href="<?= site_url('lampiran/' . $l['id'] . '/lihat') ?>" title="Lihat"><i class="bi bi-eye"></i></a><?php endif ?>
                    <a class="btn btn-soft btn-icon" href="<?= site_url('lampiran/' . $l['id'] . '/unduh') ?>" title="Unduh"><i class="bi bi-download"></i></a>
                    <?php if ($bisaKelola): ?>
                    <form method="post" action="<?= site_url('lampiran/' . $l['id'] . '/hapus') ?>" data-swal data-danger="1" data-icon="warning" data-title="Hapus lampiran?" data-text="<?= esc($l['nama_asli'], 'attr') ?>" data-confirm-text="Ya, hapus">
                        <?= csrf_field() ?><button class="btn btn-soft btn-icon text-danger" title="Hapus"><i class="bi bi-trash3"></i></button></form>
                    <?php endif ?>
                </div>
                <?php endforeach ?>
                <?php if ($bisaKelola): ?>
                <form method="post" enctype="multipart/form-data" action="<?= site_url('surat/' . $surat['id'] . '/lampiran') ?>" class="d-flex flex-wrap gap-2 mt-2">
                    <?= csrf_field() ?>
                    <input type="file" name="lampiran[]" multiple required class="form-control" style="flex:1;min-width:200px" data-max-mb="<?= $maxMb ?>" accept=".pdf,.doc,.docx,.xls,.xlsx,.ppt,.pptx,.jpg,.jpeg,.png">
                    <button class="btn btn-navy" type="submit"><i class="bi bi-upload me-1"></i> Unggah</button>
                </form>
                <div class="form-text">Berkas disimpan di luar folder publik dan hanya dapat dibuka oleh pengguna yang berhak.</div>
                <?php endif ?>
            </div>
        </div>
    </div>

    <div class="col-lg-5">
        <div class="panel">
            <div class="panel-head"><h6><i class="bi bi-diagram-3 text-orange me-1"></i> Alur Disposisi</h6></div>
            <div class="panel-body">
                <?php if (! $disposisi): ?><div class="empty py-3"><i class="bi bi-send"></i>Surat ini belum didisposisikan.</div><?php endif ?>
                <ul class="timeline">
                    <?php foreach ($disposisi as $d): ?>
                    <li>
                        <span class="tl-dot <?= esc($d['status'], 'attr') ?>"><i class="bi bi-<?= ['menunggu' => 'hourglass', 'disetujui' => 'check', 'ditolak' => 'x', 'diteruskan' => 'arrow-right', 'selesai' => 'check2-all'][$d['status']] ?? 'dot' ?>"></i></span>
                        <div><a class="table-link" href="<?= site_url('disposisi/' . $d['id']) ?>"><?= esc($d['dari_nama']) ?> → <?= esc($d['kepada_nama']) ?></a> <?= badge($d['status'], 'status_disposisi') ?></div>
                        <div class="small text-muted"><?= tgl($d['created_at'], true) ?><?= $d['parent_id'] ? ' · diteruskan' : '' ?><?= $d['batas_waktu'] ? ' · batas ' . tgl($d['batas_waktu']) : '' ?></div>
                        <?php if ($d['catatan_keputusan']): ?><div class="small mt-1"><i class="bi bi-chat-left-text text-orange"></i> <?= esc($d['catatan_keputusan']) ?></div><?php endif ?>
                    </li>
                    <?php endforeach ?>
                </ul>
            </div>
        </div>
    </div>
</div>

<?php if ($bisaBuat): ?>
<div class="modal fade" id="modalBuat" tabindex="-1" aria-hidden="true"><div class="modal-dialog modal-lg modal-dialog-scrollable"><div class="modal-content">
    <form method="post" action="<?= site_url('surat/' . $surat['id'] . '/disposisi') ?>" data-swal data-icon="question" data-title="Kirim disposisi?" data-text="Penerima akan langsung mendapat notifikasi." data-confirm-text="Ya, kirim">
        <?= csrf_field() ?>
        <div class="modal-header"><h5 class="modal-title text-navy fw-bold"><i class="bi bi-send-plus text-orange me-1"></i> Buat Disposisi</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
        <div class="modal-body"><?= view('disposisi/_fields', ['penerima' => $penerima, 'p' => 'buat']) ?></div>
        <div class="modal-footer"><button type="button" class="btn btn-soft" data-bs-dismiss="modal">Batal</button><button class="btn btn-orange" type="submit"><i class="bi bi-send me-1"></i> Kirim Disposisi</button></div>
    </form></div></div></div>
<?php endif ?>
<?= $this->endSection() ?>
