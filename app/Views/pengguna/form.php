<?= $this->extend('layouts/main') ?>
<?= $this->section('title') ?><?= $u ? 'Ubah Pengguna' : 'Tambah Pengguna' ?><?= $this->endSection() ?>
<?= $this->section('content') ?>
<?php $v = fn ($k) => old($k, $u[$k] ?? ''); $diri = $u && (int) $u['id'] === \App\Libraries\Auth::id(); ?>
<div class="mb-3"><h1 class="page-title"><?= $u ? 'Ubah Pengguna' : 'Tambah Pengguna' ?></h1></div>
<form class="panel" method="post" action="<?= site_url($u ? 'pengguna/' . $u['id'] . '/ubah' : 'pengguna/tambah') ?>" autocomplete="off">
    <?= csrf_field() ?>
    <div class="panel-body row g-3">
        <div class="col-md-6"><label class="form-label">Nama Lengkap *</label><input class="form-control" name="nama" required maxlength="150" value="<?= esc($v('nama')) ?>"></div>
        <div class="col-md-3"><label class="form-label">Username *</label><input class="form-control" name="username" required maxlength="50" value="<?= esc($v('username')) ?>"></div>
        <div class="col-md-3"><label class="form-label">Role *</label>
            <select class="form-select" name="role" <?= $diri ? 'disabled' : 'required' ?>>
                <?php foreach ($roles as $r): ?><option value="<?= $r ?>" <?= $v('role') === $r ? 'selected' : '' ?>><?= esc(role_label($r)) ?></option><?php endforeach ?></select>
            <?php if ($diri): ?><div class="form-text">Role akun sendiri tidak dapat diubah.</div><?php endif ?></div>
        <div class="col-md-6"><label class="form-label">Email</label><input type="email" class="form-control" name="email" maxlength="150" value="<?= esc($v('email')) ?>"></div>
        <div class="col-md-3"><label class="form-label">NIP</label><input class="form-control" name="nip" maxlength="30" value="<?= esc($v('nip')) ?>"></div>
        <div class="col-md-3"><label class="form-label">Telepon</label><input class="form-control" name="telepon" maxlength="30" value="<?= esc($v('telepon')) ?>"></div>
        <div class="col-md-6"><label class="form-label">Jabatan</label><input class="form-control" name="jabatan" maxlength="150" value="<?= esc($v('jabatan')) ?>"></div>
        <div class="col-md-6"><label class="form-label">Unit Kerja</label><input class="form-control" name="unit_kerja" maxlength="150" value="<?= esc($v('unit_kerja')) ?>"></div>
        <?php if (! $u): ?>
        <div class="col-md-6"><label class="form-label">Password *</label><input type="password" class="form-control" name="password" required minlength="8" autocomplete="new-password">
            <div class="form-text">Min. 8 karakter, huruf besar, kecil, dan angka.</div></div>
        <div class="col-md-6 d-flex align-items-center"><div class="form-check"><input class="form-check-input" type="checkbox" name="wajib_ganti" value="1" id="wg" checked><label class="form-check-label" for="wg">Wajib ganti password saat login pertama</label></div></div>
        <?php else: ?><div class="col-12"><div class="form-text">Untuk mengganti password, gunakan tombol <i class="bi bi-key"></i> Reset Password pada daftar pengguna.</div></div><?php endif ?>
    </div>
    <div class="panel-foot"><a href="<?= site_url('pengguna') ?>" class="btn btn-soft">Batal</a><button class="btn btn-orange" type="submit"><i class="bi bi-check2-circle me-1"></i> Simpan</button></div>
</form>
<?= $this->endSection() ?>
