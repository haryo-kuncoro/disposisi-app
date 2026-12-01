<?= $this->extend('layouts/main') ?>
<?= $this->section('title') ?>Laporan<?= $this->endSection() ?>
<?= $this->section('content') ?>
<div class="d-flex flex-wrap align-items-center gap-2 mb-3">
    <div><h1 class="page-title">Laporan Disposisi</h1><p class="page-sub">Rekap disposisi per periode.</p></div>
    <a class="btn btn-soft ms-auto" href="<?= site_url('laporan/ekspor?' . http_build_query($f)) ?>"><i class="bi bi-filetype-csv me-1"></i> Ekspor CSV</a>
</div>
<form class="panel mb-3"  method="get" action="<?= site_url('laporan') ?>"><div class="panel-body row g-2 align-items-end">
    <div class="col-sm-3"><label class="form-label">Dari</label><input type="date" class="form-control" name="dari" value="<?= esc($f['dari']) ?>"></div>
    <div class="col-sm-3"><label class="form-label">Sampai</label><input type="date" class="form-control" name="sampai" value="<?= esc($f['sampai']) ?>"></div>
    <div class="col-sm-3"><label class="form-label">Status</label><select class="form-select" name="status"><option value="">Semua</option>
        <?php foreach (\App\Models\DisposisiModel::STATUS as $k => $v): ?><option value="<?= $k ?>" <?= $f['status'] === $k ? 'selected' : '' ?>><?= $v ?></option><?php endforeach ?></select></div>
    <div class="col-sm-3"><button class="btn btn-navy w-100"><i class="bi bi-funnel me-1"></i> Tampilkan</button></div></div></form>
<div class="row g-3 mb-3">
    <?php foreach (\App\Models\DisposisiModel::STATUS as $k => $lbl): ?>
    <div class="col-6 col-md"><div class="stat glass"><span><div class="stat-num"><?= $ringkas[$k] ?? 0 ?></div><div class="stat-label"><?= $lbl ?></div></span></div></div>
    <?php endforeach ?>
    <div class="col-6 col-md"><div class="stat glass"><span><div class="stat-num text-danger"><?= $terlambat ?></div><div class="stat-label">Terlambat</div></span></div></div>
</div>
<div class="row g-3">
    <div class="col-lg-8"><div class="panel">
        <div class="table-responsive"><table class="table table-hover"><thead><tr><th>Tanggal</th><th>Surat</th><th>Dari → Kepada</th><th>Prioritas</th><th>Status</th></tr></thead><tbody>
        <?php foreach ($rows as $d): ?><tr><td class="small text-nowrap"><?= tgl($d['created_at']) ?></td>
            <td><a class="table-link" href="<?= site_url('disposisi/' . $d['id']) ?>"><?= esc(mb_strimwidth($d['perihal'], 0, 50, '…')) ?></a><div class="small text-muted"><?= esc($d['nomor_agenda']) ?></div></td>
            <td class="small"><?= esc($d['dari_nama']) ?> → <?= esc($d['kepada_nama']) ?></td><td><?= badge($d['prioritas'], 'prioritas') ?></td><td><?= badge($d['status'], 'status_disposisi') ?></td></tr><?php endforeach ?>
        <?php if (! $rows): ?><tr><td colspan="5"><div class="empty"><i class="bi bi-bar-chart"></i>Tidak ada data pada periode ini.</div></td></tr><?php endif ?></tbody></table></div>
        <div class="panel-foot"><span class="small text-muted"><?= number_format($total) ?> disposisi</span><?= $pager ?></div></div></div>
    <div class="col-lg-4"><div class="panel"><div class="panel-head"><h6>Penerima Teratas</h6></div>
        <ul class="list-group list-group-flush"><?php foreach ($teratas as $t): ?><li class="list-group-item bg-transparent d-flex justify-content-between"><span><?= esc($t['nama_penerima']) ?></span><span><b><?= $t['jml'] ?></b> <small class="text-muted">(<?= (int) $t['tuntas'] ?> selesai)</small></span></li><?php endforeach ?>
        <?php if (! $teratas): ?><li class="list-group-item bg-transparent text-muted">-</li><?php endif ?></ul></div></div>
</div>
<?= $this->endSection() ?>
