<?= $this->extend('layouts/main') ?>
<?= $this->section('title') ?>Migrasi Database<?= $this->endSection() ?>
<?= $this->section('content') ?>
<?php $tertunda = count(array_filter($daftar, fn ($r) => $r['status'] === 'tertunda')); ?>
<div class="d-flex flex-wrap align-items-center gap-2 mb-3">
    <div><h1 class="page-title">Migrasi Database</h1><p class="page-sub">Perbarui struktur tabel dari browser — tanpa perintah <code>php spark migrate</code>.</p></div>
    <form class="ms-auto" method="post" action="<?= site_url('migrasi/jalankan') ?>" data-swal data-icon="question" data-title="Jalankan migrasi?" data-text="Backup database otomatis dibuat lebih dulu, lalu migrasi tertunda dijalankan." data-confirm-text="Ya, jalankan"><?= csrf_field() ?>
        <button class="btn btn-orange" <?= $tertunda ? '' : 'disabled' ?>><i class="bi bi-play-circle me-1"></i> Jalankan Migrasi<?= $tertunda ? " ($tertunda)" : '' ?></button></form>
</div>
<?php if ($galat): ?><div class="alert alert-danger"><?= esc($galat) ?></div><?php endif ?>
<div class="alert <?= $tertunda ? 'alert-warning' : 'alert-success' ?>"><i class="bi bi-<?= $tertunda ? 'exclamation-triangle' : 'check-circle' ?> me-1"></i>
    <?= $tertunda ? "Ada $tertunda migrasi yang belum dijalankan." : 'Struktur database sudah terbaru.' ?> <span class="text-muted">CodeIgniter <?= esc($versi) ?></span></div>
<div class="panel"><div class="table-responsive"><table class="table table-hover"><thead><tr><th>Versi</th><th>Nama</th><th>Status</th><th>Batch</th><th>Dijalankan</th></tr></thead><tbody>
<?php foreach ($daftar as $r): ?><tr><td class="small"><?= esc($r['version']) ?></td><td class="fw-600"><?= esc($r['nama']) ?></td>
    <td><?= $r['status'] === 'selesai' ? '<span class="badge badge-success">Selesai</span>' : '<span class="badge badge-warning">Tertunda</span>' ?></td>
    <td><?= $r['batch'] ?? '-' ?></td><td class="small"><?= $r['waktu'] ? tgl($r['waktu'], true) : '-' ?></td></tr><?php endforeach ?></tbody></table></div></div>
<div class="panel mt-3"><div class="panel-body small text-muted"><b class="text-navy">Cara pembaruan:</b> unggah kode versi baru (jangan timpa <code>.env</code> dan folder <code>writable</code>), lalu buka halaman ini dan klik <i>Jalankan Migrasi</i>.
    Bila login gagal karena skema berubah, isi <code>app.migrationKey</code> di <code>.env</code> lalu buka <code>/pembaruan</code>.</div></div>
<?= $this->endSection() ?>
