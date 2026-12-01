<?= $this->extend('layouts/main') ?>
<?= $this->section('title') ?>Kategori Surat<?= $this->endSection() ?>
<?= $this->section('content') ?>
<div class="d-flex flex-wrap align-items-center gap-2 mb-3">
    <div><h1 class="page-title">Kategori Surat</h1><p class="page-sub">Klasifikasi untuk pengelompokan surat masuk.</p></div>
    <button class="btn btn-orange ms-auto" data-bs-toggle="modal" data-bs-target="#modalTambah"><i class="bi bi-plus-lg me-1"></i> Tambah Kategori</button>
</div>
<div class="panel">
    <form class="panel-head" method="get" action="<?= site_url('kategori') ?>">
        <div class="input-icon flex-grow-1"><i class="bi bi-search"></i><input type="search" class="form-control" name="q" value="<?= esc($q) ?>" placeholder="Cari kategori…" maxlength="100"></div>
        <button class="btn btn-navy"><i class="bi bi-funnel"></i> Cari</button><?php if ($q): ?><a class="btn btn-soft" href="<?= site_url('kategori') ?>">Reset</a><?php endif ?>
    </form>
    <div class="table-responsive"><table class="table table-hover"><thead><tr><th>Kode</th><th>Nama</th><th>Keterangan</th><th></th></tr></thead><tbody>
    <?php foreach ($rows as $r): ?>
        <tr><td class="fw-600"><?= esc($r['kode'] ?: '-') ?></td><td><?= esc($r['nama']) ?></td><td class="text-muted"><?= esc($r['keterangan'] ?: '-') ?></td>
            <td class="text-end text-nowrap">
                <button class="btn btn-soft btn-icon" data-bs-toggle="modal" data-bs-target="#modalEdit" data-edit-kategori data-action="<?= site_url('kategori/' . $r['id'] . '/ubah') ?>"
                    data-nama="<?= esc($r['nama'], 'attr') ?>" data-kode="<?= esc((string) $r['kode'], 'attr') ?>" data-ket="<?= esc((string) $r['keterangan'], 'attr') ?>"><i class="bi bi-pencil"></i></button>
                <form class="d-inline" method="post" action="<?= site_url('kategori/' . $r['id'] . '/hapus') ?>" data-swal data-danger="1" data-icon="warning" data-title="Hapus kategori?" data-text="<?= esc($r['nama'], 'attr') ?>" data-confirm-text="Ya, hapus">
                    <?= csrf_field() ?><button class="btn btn-soft btn-icon text-danger"><i class="bi bi-trash3"></i></button></form></td></tr>
    <?php endforeach ?>
    <?php if (! $rows): ?><tr><td colspan="4"><div class="empty"><i class="bi bi-tags"></i>Belum ada kategori.</div></td></tr><?php endif ?>
    </tbody></table></div>
    <div class="panel-foot"><span class="small text-muted"><?= $total ?> kategori</span><?= $pager ?></div>
</div>

<?php foreach (['Tambah' => ['modalTambah', site_url('kategori'), 'formKategoriTambah'], 'Ubah' => ['modalEdit', '', 'formKategoriEdit']] as $judul => [$mid, $action, $fid]): ?>
<div class="modal fade" id="<?= $mid ?>" tabindex="-1" aria-hidden="true"><div class="modal-dialog"><div class="modal-content">
    <form method="post" id="<?= $fid ?>" action="<?= $action ?>"><?= csrf_field() ?>
        <div class="modal-header"><h5 class="modal-title text-navy fw-bold"><?= $judul ?> Kategori</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
        <div class="modal-body row g-3">
            <div class="col-4"><label class="form-label">Kode</label><input class="form-control" name="kode" maxlength="20"></div>
            <div class="col-8"><label class="form-label">Nama *</label><input class="form-control" name="nama" required maxlength="100"></div>
            <div class="col-12"><label class="form-label">Keterangan</label><input class="form-control" name="keterangan" maxlength="255"></div>
        </div>
        <div class="modal-footer"><button type="button" class="btn btn-soft" data-bs-dismiss="modal">Batal</button><button class="btn btn-orange"><i class="bi bi-check2-circle me-1"></i> Simpan</button></div>
    </form></div></div></div>
<?php endforeach ?>
<?= $this->endSection() ?>
