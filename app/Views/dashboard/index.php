<?= $this->extend('layouts/main') ?>
<?= $this->section('title') ?>Dashboard<?= $this->endSection() ?>
<?= $this->section('content') ?>
<?php $u = auth_user(); $maks = max(1, ...array_column($grafik, 'n')); ?>
<div class="mb-4">
    <h1 class="page-title">Halo, <?= esc(explode(' ', $u['nama'])[0]) ?> 👋</h1>
    <p class="page-sub"><?= tgl_panjang(date('Y-m-d')) ?> · <?= esc(role_label($u['role'])) ?><?= $u['jabatan'] ? ' · ' . esc($u['jabatan']) : '' ?></p>
</div>

<?php if ($tertunda > 0): ?>
<div class="alert alert-warning d-flex align-items-center gap-2">
    <i class="bi bi-exclamation-triangle-fill fs-5"></i>
    <div class="flex-grow-1">Terdapat <b><?= $tertunda ?> migrasi database</b> yang belum dijalankan.</div>
    <a href="<?= site_url('migrasi') ?>" class="btn btn-sm btn-orange">Jalankan Migrasi</a>
</div>
<?php endif ?>

<div class="row g-3 mb-4">
    <?php foreach ([
        ['Menunggu keputusan saya', $kartu['menunggu'], 'hourglass-split', 'orange', 'disposisi?tab=masuk&status=menunggu'],
        ['Sedang saya kerjakan', $kartu['berjalan'], 'play-circle', 'navy', 'disposisi?tab=masuk&status=disetujui'],
        ['Melewati batas waktu', $kartu['terlambat'], 'alarm', 'red', 'disposisi?tab=masuk'],
        ['Selesai bulan ini', $kartu['selesai'], 'check2-circle', 'green', 'disposisi?tab=masuk&status=selesai'],
    ] as [$label, $n, $icon, $warna, $url]): ?>
    <div class="col-6 col-xl-3">
        <a href="<?= site_url($url) ?>" class="stat glass text-reset d-flex h-100">
            <span class="stat-icon <?= $warna ?>"><i class="bi bi-<?= $icon ?>"></i></span>
            <span><div class="stat-num"><?= $n ?></div><div class="stat-label"><?= $label ?></div></span>
        </a>
    </div>
    <?php endforeach ?>
</div>

<div class="row g-3 mb-3">
    <div class="col-lg-7">
        <div class="panel h-100">
            <div class="panel-head"><h6><i class="bi bi-hourglass-split text-orange me-1"></i> Disposisi untuk Saya</h6><a href="<?= site_url('disposisi') ?>" class="ms-auto small">Semua</a></div>
            <?php if (! $menungguSaya): ?><div class="empty"><i class="bi bi-inboxes"></i>Tidak ada disposisi yang menunggu.</div><?php else: ?>
            <div class="table-responsive"><table class="table table-hover">
                <thead><tr><th>Surat</th><th>Dari</th><th>Prioritas</th><th>Batas</th><th>Status</th></tr></thead><tbody>
                <?php foreach ($menungguSaya as $d): ?>
                <tr class="<?= is_terlambat($d['batas_waktu'], $d['status']) ? 'row-late' : '' ?> <?= $d['dibaca_at'] ? '' : 'row-unread' ?>">
                    <td><a class="table-link" href="<?= site_url('disposisi/' . $d['id']) ?>"><?= esc(mb_strimwidth($d['perihal'], 0, 48, '…')) ?></a><div class="small text-muted"><?= esc($d['nomor_agenda']) ?></div></td>
                    <td><?= esc($d['dari_nama']) ?></td>
                    <td><?= badge($d['prioritas'], 'prioritas') ?></td>
                    <td class="text-nowrap"><?= tgl($d['batas_waktu']) ?></td>
                    <td><?= badge($d['status'], 'status_disposisi') ?></td>
                </tr>
                <?php endforeach ?></tbody></table></div>
            <?php endif ?>
        </div>
    </div>
    <div class="col-lg-5">
        <div class="panel h-100">
            <div class="panel-head"><h6><i class="bi bi-graph-up text-orange me-1"></i> Surat Masuk 6 Bulan Terakhir</h6></div>
            <div class="panel-body">
                <div class="bars">
                    <?php foreach ($grafik as $g): ?>
                    <div class="bar-col"><b><?= $g['n'] ?></b><div class="bar" style="height:<?= max(3, round($g['n'] / $maks * 100)) ?>%"></div><span><?= esc($g['label']) ?></span></div>
                    <?php endforeach ?>
                </div>
                <hr>
                <div class="d-flex flex-wrap gap-2 small">
                    <span><?= badge('baru', 'status_surat') ?> <?= $stat['baru'] ?></span>
                    <span><?= badge('proses', 'status_surat') ?> <?= $stat['proses'] ?></span>
                    <span><?= badge('selesai', 'status_surat') ?> <?= $stat['selesai'] ?></span>
                    <span><?= badge('ditolak', 'status_surat') ?> <?= $stat['ditolak'] ?></span>
                    <span class="ms-auto text-muted">Total: <b class="text-navy"><?= $stat['total'] ?></b></span>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="row g-3">
    <div class="col-lg-<?= $aktivitas ? '7' : '12' ?>">
        <div class="panel h-100">
            <div class="panel-head"><h6><i class="bi bi-envelope-open text-orange me-1"></i> Surat Terbaru</h6><a href="<?= site_url('surat') ?>" class="ms-auto small">Semua</a></div>
            <?php if (! $suratBaru): ?><div class="empty"><i class="bi bi-envelope"></i>Belum ada surat.</div><?php else: ?>
            <div class="table-responsive"><table class="table table-hover"><thead><tr><th>Agenda</th><th>Perihal</th><th>Asal</th><th>Sifat</th><th>Status</th></tr></thead><tbody>
            <?php foreach ($suratBaru as $s): ?>
                <tr><td class="text-nowrap small"><?= esc($s['nomor_agenda']) ?></td>
                    <td><a class="table-link" href="<?= site_url('surat/' . $s['id']) ?>"><?= esc(mb_strimwidth($s['perihal'], 0, 50, '…')) ?></a></td>
                    <td class="small"><?= esc(mb_strimwidth($s['asal_surat'], 0, 28, '…')) ?></td>
                    <td><?= badge($s['sifat'], 'sifat') ?></td><td><?= badge($s['status'], 'status_surat') ?></td></tr>
            <?php endforeach ?></tbody></table></div>
            <?php endif ?>
        </div>
    </div>
    <?php if ($aktivitas): ?>
    <div class="col-lg-5">
        <div class="panel h-100">
            <div class="panel-head"><h6><i class="bi bi-shield-check text-orange me-1"></i> Aktivitas Terbaru</h6><a href="<?= site_url('audit-log') ?>" class="ms-auto small">Audit log</a></div>
            <ul class="list-group list-group-flush">
            <?php foreach ($aktivitas as $a): ?>
                <li class="list-group-item bg-transparent small"><b><?= esc($a['username'] ?? 'sistem') ?></b> · <?= esc($a['aksi']) ?>
                    <div class="text-muted"><?= esc(mb_strimwidth((string) $a['deskripsi'], 0, 80, '…')) ?> — <?= waktu_lalu($a['created_at']) ?></div></li>
            <?php endforeach ?></ul>
        </div>
    </div>
    <?php endif ?>
</div>
<?= $this->endSection() ?>
