<?= $this->extend('layouts/main') ?>
<?= $this->section('title') ?>Profil<?= $this->endSection() ?>
<?= $this->section('content') ?>
<?php $v = fn ($k) => old($k, $u[$k] ?? ''); ?>
<div class="mb-3"><h1 class="page-title">Profil Saya</h1><p class="page-sub">@<?= esc($u['username']) ?> · <?= esc(role_label($u['role'])) ?></p></div>
<form class="panel" method="post" action="<?= site_url('profil') ?>"><?= csrf_field() ?>
    <div class="panel-body row g-3">
        <div class="col-md-6"><label class="form-label">Nama Lengkap *</label><input class="form-control" name="nama" required maxlength="150" value="<?= esc($v('nama')) ?>"></div>
        <div class="col-md-6"><label class="form-label">Email</label><input type="email" class="form-control" name="email" maxlength="150" value="<?= esc($v('email')) ?>"></div>
        <div class="col-md-6"><label class="form-label">Jabatan</label><input class="form-control" name="jabatan" maxlength="150" value="<?= esc($v('jabatan')) ?>"></div>
        <div class="col-md-6"><label class="form-label">Telepon</label><input class="form-control" name="telepon" maxlength="30" value="<?= esc($v('telepon')) ?>"></div>
    </div>
    <div class="panel-foot"><a class="btn btn-soft" href="<?= site_url('profil/password') ?>"><i class="bi bi-key me-1"></i> Ganti Password</a><button class="btn btn-orange"><i class="bi bi-check2-circle me-1"></i> Simpan</button></div>
</form>
<?= $this->endSection() ?>
