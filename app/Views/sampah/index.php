<?= $this->extend('layouts/main') ?>
<?= $this->section('title') ?>Tong Sampah<?= $this->endSection() ?>
<?= $this->section('content') ?>
<?php $super = has_role('superadmin'); ?>
<div class="mb-3"><h1 class="page-title">Tong Sampah</h1><p class="page-sub">Pulihkan data yang terhapus<?= $super ? ', atau hapus permanen.' : '. Hapus permanen hanya dapat dilakukan superadmin.' ?></p></div>
<div class="panel">
    <div class="panel-head pb-0 border-0"><ul class="nav nav-pills gap-1 flex-wrap">
        <?php foreach ($meta as $k => $m): ?>
        <li class="nav-item"><a class="nav-link <?= $tipe === $k ? 'active' : '' ?>" style="<?= $tipe === $k ? 'background:var(--navy-700)' : 'color:var(--navy-700)' ?>" href="<?= site_url('sampah?tipe=' . $k) ?>"><?= $m[0] ?> <span class="badge <?= $tipe === $k ? 'bg-light text-dark' : 'badge-secondary' ?>"><?= $hitung[$k] ?></span></a></li>
        <?php endforeach ?></ul></div>
    <form class="panel-head" method="get" action="<?= site_url('sampah') ?>"><input type="hidden" name="tipe" value="<?= esc($tipe, 'attr') ?>">
        <div class="input-icon flex-grow-1"><i class="bi bi-search"></i><input type="search" class="form-control" name="q" value="<?= esc($q) ?>" placeholder="Cari di tong sampah…" maxlength="100"></div>
        <button class="btn btn-navy"><i class="bi bi-funnel"></i> Cari</button></form>
    <?php if (! $rows): ?><div class="empty"><i class="bi bi-trash3"></i>Tong sampah <?= esc(strtolower($meta[$tipe][0])) ?> kosong.</div><?php else: ?>
    <div class="table-responsive"><table class="table table-hover"><thead><tr><th>Data</th><th>Keterangan</th><th>Dihapus</th><th></th></tr></thead><tbody>
    <?php foreach ($rows as $r):
        switch ($tipe) {
            case 'surat': $judul = $r['perihal']; $ket = $r['nomor_agenda'] . ' · ' . $r['asal_surat']; break;
            case 'disposisi': $judul = 'Disposisi #' . $r['id'] . ' — ' . ($r['perihal'] ?? '(surat dihapus)'); $ket = 'Kepada: ' . ($r['kepada_nama'] ?? '-') . ' · ' . $r['status']; break;
            case 'lampiran': $judul = $r['nama_asli']; $ket = ukuran_file($r['ukuran']) . ' · surat ' . ($r['nomor_agenda'] ?? '-'); break;
            case 'pengguna': $judul = $r['nama']; $ket = '@' . $r['username'] . ' · ' . role_label($r['role']); break;
            default: $judul = $r['nama']; $ket = $r['kode'] ?: '-';
        } ?>
        <tr><td class="fw-600"><?= esc($judul) ?></td><td class="text-muted small"><?= esc($ket) ?></td><td class="small text-nowrap"><?= tgl($r['deleted_at'], true) ?></td>
            <td class="text-end text-nowrap">
                <form class="d-inline" method="post" action="<?= site_url("sampah/$tipe/{$r['id']}/pulihkan") ?>" data-swal data-icon="question" data-title="Pulihkan data ini?" data-text="<?= esc($judul, 'attr') ?>" data-confirm-text="Ya, pulihkan">
                    <?= csrf_field() ?><button class="btn btn-soft btn-sm"><i class="bi bi-arrow-counterclockwise me-1"></i>Pulihkan</button></form>
                <?php if ($super): ?>
                <form class="d-inline" method="post" action="<?= site_url("sampah/$tipe/{$r['id']}/hapus") ?>" data-swal data-danger="1" data-icon="warning" data-title="Hapus permanen?" data-text="Data<?= $tipe === 'surat' || $tipe === 'lampiran' ? ' beserta berkas fisiknya' : '' ?> akan hilang selamanya dan tidak dapat dipulihkan." data-confirm-text="Ya, hapus permanen">
                    <?= csrf_field() ?><button class="btn btn-soft btn-sm text-danger"><i class="bi bi-x-octagon me-1"></i>Hapus Permanen</button></form>
                <?php endif ?></td></tr>
    <?php endforeach ?></tbody></table></div><?php endif ?>
    <div class="panel-foot"><span class="small text-muted"><?= number_format($total) ?> item</span><?= $pager ?></div>
</div>
<?= $this->endSection() ?>
