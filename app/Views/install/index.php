<?= $this->extend('layouts/auth') ?>
<?= $this->section('title') ?>Instalasi<?= $this->endSection() ?>
<?= $this->section('wide') ?>wide<?= $this->endSection() ?>
<?= $this->section('content') ?>
<h2 class="h6 text-navy fw-bold text-center mb-3">Instalasi Aplikasi</h2>
<?php if ($dbError): ?>
    <div class="alert alert-danger"><?= $dbError ?></div>
    <p class="small text-muted">Salin <code>.env.example</code> menjadi <code>.env</code>, isi <code>database.default.*</code> dan <code>app.baseURL</code>, lalu muat ulang halaman ini.</p>
<?php else: ?>
<div class="alert alert-info py-2 small"><i class="bi bi-check-circle me-1"></i> Koneksi database berhasil. Migrasi tabel dijalankan otomatis saat Anda menekan <b>Pasang Aplikasi</b>.</div>
<form action="<?= site_url('install') ?>" method="post" class="row g-3">
    <?= csrf_field() ?>
    <?php if ($butuhKey): ?>
    <div class="col-12"><label class="form-label">Kunci Instalasi (app.installKey di .env)</label>
        <input type="password" name="install_key" class="form-control" required autocomplete="off"></div>
    <?php endif ?>
    <div class="col-12"><label class="form-label">Nama Lengkap Superadmin</label>
        <input type="text" name="nama" class="form-control" value="<?= esc(old('nama')) ?>" required maxlength="150"></div>
    <div class="col-md-6"><label class="form-label">Username</label>
        <input type="text" name="username" class="form-control" value="<?= esc(old('username')) ?>" required maxlength="50" autocomplete="off"></div>
    <div class="col-md-6"><label class="form-label">Email (opsional)</label>
        <input type="email" name="email" class="form-control" value="<?= esc(old('email')) ?>" maxlength="150"></div>
    <div class="col-md-6"><label class="form-label">Password</label>
        <input type="password" name="password" class="form-control" required minlength="8" autocomplete="new-password">
        <div class="form-text">Min. 8 karakter, huruf besar, kecil, dan angka.</div></div>
    <div class="col-md-6"><label class="form-label">Ulangi Password</label>
        <input type="password" name="password2" class="form-control" required autocomplete="new-password"></div>
    <div class="col-12"><div class="form-check">
        <input class="form-check-input" type="checkbox" name="demo" value="1" id="demo">
        <label class="form-check-label" for="demo">Buat akun contoh (admin, operator, 2 pejabat) untuk mencoba aplikasi</label></div></div>
    <div class="col-12"><button class="btn btn-orange w-100 py-2" type="submit"><i class="bi bi-rocket-takeoff me-1"></i> Pasang Aplikasi</button></div>
</form>
<?php endif ?>
<?= $this->endSection() ?>
