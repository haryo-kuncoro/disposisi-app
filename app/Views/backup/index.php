<?= $this->extend('layouts/main') ?>
<?= $this->section('title') ?>Backup Database<?= $this->endSection() ?>
<?= $this->section('content') ?>
<div class="d-flex flex-wrap align-items-center gap-2 mb-3">
    <div><h1 class="page-title">Backup Database</h1><p class="page-sub">File backup disimpan di <code>writable/backups</code> (di luar folder publik) dan hanya dapat diunduh superadmin.</p></div>
    <?php if ($didukung): ?>
    <form class="ms-auto" method="post" action="<?= site_url('backup/buat') ?>" data-swal data-icon="question" data-title="Buat backup sekarang?" data-text="Seluruh tabel database akan diekspor ke file SQL." data-confirm-text="Ya, buat backup"><?= csrf_field() ?>
        <button class="btn btn-orange"><i class="bi bi-database-add me-1"></i> Buat Backup</button></form><?php endif ?>
</div>
<?php if (! $didukung): ?><div class="alert alert-warning">Backup bawaan hanya mendukung MySQL/MariaDB (driver MySQLi).</div><?php endif ?>
<div class="panel">
    <?php if (! $daftar): ?><div class="empty"><i class="bi bi-database"></i>Belum ada file backup.</div><?php else: ?>
    <div class="table-responsive"><table class="table table-hover"><thead><tr><th>File</th><th>Jenis</th><th>Ukuran</th><th>Dibuat</th><th></th></tr></thead><tbody>
    <?php foreach ($daftar as $b): ?><tr><td class="small fw-600"><i class="bi bi-file-earmark-code text-orange me-1"></i><?= esc($b['nama']) ?></td>
        <td><span class="badge badge-navy"><?= esc($b['label']) ?></span></td><td><?= ukuran_file($b['ukuran']) ?></td><td class="small"><?= tgl(date('Y-m-d H:i:s', $b['waktu']), true) ?></td>
        <td class="text-end text-nowrap">
            <a class="btn btn-soft btn-icon" href="<?= site_url('backup/unduh/' . $b['nama']) ?>" title="Unduh"><i class="bi bi-download"></i></a>
            <form class="d-inline" method="post" action="<?= site_url('backup/pulihkan/' . $b['nama']) ?>" data-swal data-danger="1" data-icon="warning" data-title="Pulihkan database?"
                  data-text="Seluruh data saat ini akan DITIMPA dengan isi backup. Backup pengaman dibuat otomatis lebih dulu." data-confirm-text="Pulihkan"
                  data-input="text" data-input-label='Ketik PULIHKAN untuk konfirmasi' data-input-equal="PULIHKAN" data-input-required="1" data-input-target="konfirmasi"><?= csrf_field() ?>
                <input type="hidden" name="konfirmasi" value=""><button class="btn btn-soft btn-icon" title="Pulihkan"><i class="bi bi-arrow-counterclockwise"></i></button></form>
            <form class="d-inline" method="post" action="<?= site_url('backup/hapus/' . $b['nama']) ?>" data-swal data-danger="1" data-icon="warning" data-title="Hapus file backup?" data-text="<?= esc($b['nama'], 'attr') ?>" data-confirm-text="Ya, hapus"><?= csrf_field() ?>
                <button class="btn btn-soft btn-icon text-danger" title="Hapus"><i class="bi bi-trash3"></i></button></form></td></tr><?php endforeach ?></tbody></table></div><?php endif ?>
</div>
<?= $this->endSection() ?>
