<?= $this->extend('layouts/main') ?>
<?= $this->section('title') ?>Ganti Password<?= $this->endSection() ?>
<?= $this->section('content') ?>
<div class="mb-3"><h1 class="page-title">Ganti Password</h1>
<?php if ($wajib): ?><p class="page-sub text-danger">Anda wajib mengganti password sebelum melanjutkan.</p><?php endif ?></div>
<form class="panel" style="max-width:520px" method="post" action="<?= site_url('profil/password') ?>"><?= csrf_field() ?>
    <div class="panel-body row g-3">
        <div class="col-12"><label class="form-label">Password Lama</label><input type="password" class="form-control" name="password_lama" required autocomplete="current-password"></div>
        <div class="col-12"><label class="form-label">Password Baru</label><input type="password" class="form-control" name="password_baru" required minlength="8" autocomplete="new-password"><div class="form-text">Min. 8 karakter, huruf besar, kecil, dan angka.</div></div>
        <div class="col-12"><label class="form-label">Ulangi Password Baru</label><input type="password" class="form-control" name="password_baru2" required autocomplete="new-password"></div>
    </div>
    <div class="panel-foot"><span></span><button class="btn btn-orange"><i class="bi bi-check2-circle me-1"></i> Simpan Password</button></div>
</form>
<?= $this->endSection() ?>
