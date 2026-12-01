<?= $this->extend('layouts/main') ?>
<?= $this->section('title') ?>Notifikasi<?= $this->endSection() ?>
<?= $this->section('content') ?>
<div class="d-flex flex-wrap align-items-center gap-2 mb-3"><div><h1 class="page-title">Notifikasi</h1></div>
    <form class="ms-auto" method="post" action="<?= site_url('notifikasi/baca-semua') ?>"><?= csrf_field() ?><button class="btn btn-soft"><i class="bi bi-check2-all me-1"></i> Tandai semua dibaca</button></form></div>
<div class="panel">
    <?php if (! $rows): ?><div class="empty"><i class="bi bi-bell-slash"></i>Belum ada notifikasi.</div><?php endif ?>
    <?php foreach ($rows as $n): ?>
    <a class="d-block px-3 py-3 border-bottom text-reset <?= $n['dibaca_at'] ? '' : 'bg-warning-subtle' ?>" href="<?= site_url('notifikasi/buka/' . $n['id']) ?>">
        <div class="d-flex justify-content-between"><b class="text-navy"><?= esc($n['judul']) ?></b><small class="text-muted"><?= waktu_lalu($n['created_at']) ?></small></div>
        <div class="small text-muted"><?= esc($n['pesan']) ?></div></a>
    <?php endforeach ?>
    <div class="panel-foot"><span class="small text-muted"><?= $total ?> notifikasi</span><?= $pager ?></div>
</div>
<?= $this->endSection() ?>
