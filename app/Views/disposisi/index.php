<?= $this->extend('layouts/main') ?>
<?= $this->section('title') ?>Disposisi<?= $this->endSection() ?>
<?= $this->section('content') ?>
<div class="mb-3"><h1 class="page-title">Disposisi</h1><p class="page-sub">Pantau disposisi yang masuk, yang Anda kirim, dan keputusan setiap penerima.</p></div>
<div class="panel">
    <div class="panel-head pb-0 border-0">
        <ul class="nav nav-pills gap-1">
            <?php $tabs = ['masuk' => ['Diterima', 'inbox'], 'keluar' => ['Dikirim', 'send']]; if (\App\Libraries\Auth::isAdmin()) { $tabs['semua'] = ['Semua', 'collection']; } ?>
            <?php foreach ($tabs as $k => [$lbl, $ic]): ?>
            <li class="nav-item"><a class="nav-link <?= $tab === $k ? 'active' : '' ?>" style="<?= $tab === $k ? 'background:var(--navy-700)' : 'color:var(--navy-700)' ?>" href="<?= site_url('disposisi?tab=' . $k) ?>">
                <i class="bi bi-<?= $ic ?> me-1"></i><?= $lbl ?><?php if ($k === 'masuk' && $menungguMasuk): ?> <span class="badge bg-danger"><?= $menungguMasuk ?></span><?php endif ?></a></li>
            <?php endforeach ?>
        </ul>
    </div>
    <form class="panel-head" method="get" action="<?= site_url('disposisi') ?>">
        <input type="hidden" name="tab" value="<?= esc($tab, 'attr') ?>">
        <div class="input-icon flex-grow-1" style="min-width:220px"><i class="bi bi-search"></i>
            <input type="search" class="form-control" name="q" value="<?= esc($filter['q']) ?>" placeholder="Cari perihal, nomor surat, pengirim, penerima…" maxlength="100"></div>
        <select name="status" class="form-select w-auto"><option value="">Semua status</option>
            <?php foreach (\App\Models\DisposisiModel::STATUS as $k => $v): ?><option value="<?= $k ?>" <?= $filter['status'] === $k ? 'selected' : '' ?>><?= $v ?></option><?php endforeach ?></select>
        <select name="prioritas" class="form-select w-auto"><option value="">Semua prioritas</option>
            <?php foreach (\App\Models\DisposisiModel::PRIORITAS as $k => $v): ?><option value="<?= $k ?>" <?= $filter['prioritas'] === $k ? 'selected' : '' ?>><?= $v ?></option><?php endforeach ?></select>
        <button class="btn btn-navy"><i class="bi bi-funnel"></i> Filter</button>
        <?php if (array_filter($filter)): ?><a class="btn btn-soft" href="<?= site_url('disposisi?tab=' . $tab) ?>">Reset</a><?php endif ?>
    </form>
    <?php if (! $rows): ?><div class="empty"><i class="bi bi-inbox"></i>Tidak ada disposisi.</div><?php else: ?>
    <div class="table-responsive"><table class="table table-hover">
        <thead><tr><th>Surat</th><th>Dari</th><th>Kepada</th><th>Prioritas</th><th>Batas Waktu</th><th>Status</th><th>Dikirim</th></tr></thead><tbody>
        <?php foreach ($rows as $d): $late = is_terlambat($d['batas_waktu'], $d['status']); ?>
        <tr class="<?= $late ? 'row-late' : '' ?> <?= (! $d['dibaca_at'] && $tab === 'masuk') ? 'row-unread' : '' ?>">
            <td style="min-width:240px"><a class="table-link" href="<?= site_url('disposisi/' . $d['id']) ?>"><?= esc($d['perihal']) ?></a>
                <div class="small text-muted"><?= esc($d['nomor_agenda']) ?> · <?= esc($d['asal_surat']) ?></div></td>
            <td><?= esc($d['dari_nama']) ?></td>
            <td><?= esc($d['kepada_nama']) ?></td>
            <td><?= badge($d['prioritas'], 'prioritas') ?></td>
            <td class="text-nowrap"><?= tgl($d['batas_waktu']) ?><?= $late ? ' <i class="bi bi-alarm-fill text-danger" title="Terlambat"></i>' : '' ?></td>
            <td><?= badge($d['status'], 'status_disposisi') ?></td>
            <td class="text-nowrap small text-muted"><?= waktu_lalu($d['created_at']) ?></td>
        </tr>
        <?php endforeach ?></tbody></table></div>
    <?php endif ?>
    <div class="panel-foot"><span class="small text-muted"><?= number_format($total) ?> disposisi</span><?= $pager ?></div>
</div>
<?= $this->endSection() ?>
