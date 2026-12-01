<?= $this->extend('layouts/auth') ?>
<?= $this->section('title') ?>Pembaruan<?= $this->endSection() ?>
<?= $this->section('content') ?>
<h2 class="h6 text-navy fw-bold text-center mb-3">Pembaruan Database</h2>
<p class="text-center small <?= $tertunda ? 'text-warning' : 'text-muted' ?>"><?= $tertunda === null ? 'Status migrasi tidak dapat dibaca.' : ($tertunda > 0 ? "$tertunda migrasi menunggu dijalankan." : 'Database sudah terbaru.') ?></p>
<form method="post" action="<?= site_url('pembaruan') ?>" data-swal data-icon="question" data-title="Jalankan pembaruan?" data-confirm-text="Ya, jalankan"><?= csrf_field() ?>
    <div class="mb-3"><label class="form-label">Kunci Pembaruan (app.migrationKey)</label><input type="password" name="kunci" class="form-control" required autocomplete="off"></div>
    <button class="btn btn-orange w-100"><i class="bi bi-arrow-repeat me-1"></i> Jalankan Migrasi</button></form>
<?= $this->endSection() ?>
