<?= $this->extend('layouts/main') ?>
<?= $this->section('title') ?>Pengaturan<?= $this->endSection() ?>
<?= $this->section('content') ?>
<?php $v = fn ($k) => old($k, setting($k)); ?>
<div class="mb-3"><h1 class="page-title">Pengaturan Aplikasi</h1><p class="page-sub">Identitas instansi dan kop lembar disposisi.</p></div>
<form class="panel" method="post" enctype="multipart/form-data" action="<?= site_url('pengaturan') ?>"><?= csrf_field() ?>
    <div class="panel-body row g-3">
        <div class="col-md-6"><label class="form-label">Nama Aplikasi *</label><input class="form-control" name="app_nama" required maxlength="60" value="<?= esc($v('app_nama')) ?>"></div>
        <div class="col-md-6"><label class="form-label">Nama Instansi *</label><input class="form-control" name="instansi_nama" required maxlength="150" value="<?= esc($v('instansi_nama')) ?>"></div>
        <div class="col-md-8"><label class="form-label">Alamat Instansi</label><input class="form-control" name="instansi_alamat" maxlength="300" value="<?= esc($v('instansi_alamat')) ?>"></div>
        <div class="col-md-4"><label class="form-label">Telepon</label><input class="form-control" name="instansi_telp" maxlength="60" value="<?= esc($v('instansi_telp')) ?>"></div>
        <div class="col-md-3"><label class="form-label">Prefix No. Agenda *</label><input class="form-control" name="prefix_agenda" required maxlength="10" value="<?= esc($v('prefix_agenda')) ?>"></div>
        <div class="col-md-3"><label class="form-label">Maks. Upload (MB) *</label><input type="number" min="1" max="50" class="form-control" name="max_upload_mb" required value="<?= esc($v('max_upload_mb')) ?>">
            <div class="form-text">Pastikan <code>upload_max_filesize</code> PHP sama/lebih besar.</div></div>
        <div class="col-md-6"><label class="form-label">Logo (PNG/JPG, maks. 1 MB)</label><input type="file" class="form-control" name="logo" accept="image/png,image/jpeg" data-max-mb="1">
            <?php if (setting('logo')): ?><div class="mt-2"><img src="<?= site_url('aset/logo') ?>" alt="Logo" style="height:48px"></div><?php endif ?></div>
    </div>
    <div class="panel-foot"><span></span><button class="btn btn-orange"><i class="bi bi-check2-circle me-1"></i> Simpan Pengaturan</button></div>
</form>
<?= $this->endSection() ?>
