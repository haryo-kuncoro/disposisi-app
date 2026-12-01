<?= $this->extend('layouts/main') ?>
<?= $this->section('title') ?><?= $surat ? 'Ubah Surat' : 'Catat Surat Baru' ?><?= $this->endSection() ?>
<?= $this->section('content') ?>
<?php $v = fn ($k) => old($k, $surat[$k] ?? ''); $maxMb = (int) setting('max_upload_mb', '10'); ?>
<div class="mb-3"><h1 class="page-title"><?= $surat ? 'Ubah Surat' : 'Catat Surat Masuk' ?></h1>
<p class="page-sub">No. Agenda: <b class="text-navy"><?= esc($nomorAgenda) ?></b><?= $surat ? '' : ' (dibuat otomatis saat disimpan)' ?></p></div>
<form class="panel" method="post" enctype="multipart/form-data" action="<?= site_url($surat ? 'surat/' . $surat['id'] . '/ubah' : 'surat/tambah') ?>">
    <?= csrf_field() ?>
    <div class="panel-body row g-3">
        <div class="col-md-6"><label class="form-label">Nomor Surat <span class="text-danger">*</span></label>
            <input class="form-control" name="nomor_surat" required maxlength="120" value="<?= esc($v('nomor_surat')) ?>"></div>
        <div class="col-md-3"><label class="form-label">Tanggal Surat <span class="text-danger">*</span></label>
            <input type="date" class="form-control" name="tanggal_surat" required value="<?= esc($v('tanggal_surat')) ?>"></div>
        <div class="col-md-3"><label class="form-label">Tanggal Diterima <span class="text-danger">*</span></label>
            <input type="date" class="form-control" name="tanggal_terima" required value="<?= esc($v('tanggal_terima') ?: date('Y-m-d')) ?>"></div>
        <div class="col-md-6"><label class="form-label">Asal / Pengirim <span class="text-danger">*</span></label>
            <input class="form-control" name="asal_surat" required maxlength="200" value="<?= esc($v('asal_surat')) ?>"></div>
        <div class="col-md-3"><label class="form-label">Kategori</label>
            <select class="form-select" name="kategori_id"><option value="">— Pilih —</option>
                <?php foreach ($kategori as $k): ?><option value="<?= $k['id'] ?>" <?= (string) $v('kategori_id') === (string) $k['id'] ? 'selected' : '' ?>><?= esc($k['nama']) ?></option><?php endforeach ?></select></div>
        <div class="col-md-3"><label class="form-label">Sifat <span class="text-danger">*</span></label>
            <select class="form-select" name="sifat" required>
                <?php foreach (\App\Models\SuratModel::SIFAT as $k => $lbl): ?><option value="<?= $k ?>" <?= ($v('sifat') ?: 'biasa') === $k ? 'selected' : '' ?>><?= $lbl ?></option><?php endforeach ?></select>
            <div class="form-text">"Rahasia" hanya terlihat oleh pembuat &amp; pihak yang didisposisi.</div></div>
        <div class="col-12"><label class="form-label">Perihal <span class="text-danger">*</span></label>
            <input class="form-control" name="perihal" required maxlength="255" value="<?= esc($v('perihal')) ?>"></div>
        <div class="col-12"><label class="form-label">Ringkasan Isi</label>
            <textarea class="form-control" name="ringkasan" rows="4" maxlength="5000"><?= esc($v('ringkasan')) ?></textarea></div>
        <div class="col-12"><label class="form-label">Lampiran / Berkas</label>
            <input type="file" class="form-control" name="lampiran[]" multiple data-max-mb="<?= $maxMb ?>" accept=".pdf,.doc,.docx,.xls,.xlsx,.ppt,.pptx,.jpg,.jpeg,.png">
            <div class="form-text">PDF, Word, Excel, PowerPoint, JPG, PNG — maks. <?= $maxMb ?> MB per berkas. Disimpan aman di luar folder publik.</div></div>
    </div>
    <div class="panel-foot"><a href="<?= site_url($surat ? 'surat/' . $surat['id'] : 'surat') ?>" class="btn btn-soft">Batal</a>
        <button class="btn btn-orange" type="submit"><i class="bi bi-check2-circle me-1"></i> Simpan</button></div>
</form>
<?= $this->endSection() ?>
