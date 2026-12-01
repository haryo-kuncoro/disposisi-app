<?= $this->extend('layouts/main') ?>
<?= $this->section('title') ?>Surat Masuk<?= $this->endSection() ?>
<?= $this->section('content') ?>
<div class="d-flex flex-wrap align-items-center gap-2 mb-3">
    <div><h1 class="page-title">Surat Masuk</h1><p class="page-sub">Register surat dan berkas yang akan didisposisikan.</p></div>
    <?php if (has_role('superadmin', 'admin', 'operator')): ?>
    <a href="<?= site_url('surat/tambah') ?>" class="btn btn-orange ms-auto"><i class="bi bi-plus-lg me-1"></i> Catat Surat Baru</a>
    <?php endif ?>
</div>
<div class="panel">
    <form class="panel-head" method="get" action="<?= site_url('surat') ?>">
        <div class="input-icon flex-grow-1" style="min-width:220px"><i class="bi bi-search"></i>
            <input type="search" class="form-control" name="q" value="<?= esc($filter['q']) ?>" placeholder="Cari perihal, nomor surat/agenda, asal…" maxlength="100"></div>
        <select name="status" class="form-select w-auto"><option value="">Semua status</option>
            <?php foreach (['baru' => 'Baru', 'proses' => 'Diproses', 'selesai' => 'Selesai', 'ditolak' => 'Ditolak'] as $k => $v): ?><option value="<?= $k ?>" <?= $filter['status'] === $k ? 'selected' : '' ?>><?= $v ?></option><?php endforeach ?></select>
        <select name="sifat" class="form-select w-auto"><option value="">Semua sifat</option>
            <?php foreach (\App\Models\SuratModel::SIFAT as $k => $v): ?><option value="<?= $k ?>" <?= $filter['sifat'] === $k ? 'selected' : '' ?>><?= $v ?></option><?php endforeach ?></select>
        <select name="kategori_id" class="form-select w-auto"><option value="">Semua kategori</option>
            <?php foreach ($kategori as $k): ?><option value="<?= $k['id'] ?>" <?= (string) $filter['kategori_id'] === (string) $k['id'] ? 'selected' : '' ?>><?= esc($k['nama']) ?></option><?php endforeach ?></select>
        <input type="date" class="form-control w-auto" name="dari" value="<?= esc($filter['dari']) ?>" title="Diterima dari">
        <input type="date" class="form-control w-auto" name="sampai" value="<?= esc($filter['sampai']) ?>" title="Diterima sampai">
        <button class="btn btn-navy" type="submit"><i class="bi bi-funnel"></i> Filter</button>
        <?php if (array_filter($filter)): ?><a class="btn btn-soft" href="<?= site_url('surat') ?>">Reset</a><?php endif ?>
    </form>
    <?php if (! $rows): ?><div class="empty"><i class="bi bi-envelope-x"></i>Tidak ada surat yang cocok.</div><?php else: ?>
    <div class="table-responsive"><table class="table table-hover">
        <thead><tr><th>No. Agenda</th><th>Surat</th><th>Diterima</th><th>Kategori</th><th>Sifat</th><th>Status</th><th></th></tr></thead><tbody>
        <?php foreach ($rows as $s): ?>
        <tr>
            <td class="text-nowrap small fw-600"><?= esc($s['nomor_agenda']) ?></td>
            <td style="min-width:260px"><a class="table-link" href="<?= site_url('surat/' . $s['id']) ?>"><?= esc($s['perihal']) ?></a>
                <div class="small text-muted"><?= esc($s['nomor_surat']) ?> · <?= esc($s['asal_surat']) ?></div></td>
            <td class="text-nowrap"><?= tgl($s['tanggal_terima']) ?></td>
            <td><?= esc($s['kategori_nama'] ?? '-') ?></td>
            <td><?= badge($s['sifat'], 'sifat') ?></td>
            <td><?= badge($s['status'], 'status_surat') ?></td>
            <td class="text-end text-nowrap">
                <a href="<?= site_url('surat/' . $s['id']) ?>" class="btn btn-soft btn-icon" title="Detail"><i class="bi bi-eye"></i></a>
                <?php if (\App\Libraries\Access::bisaKelolaSurat($s)): ?>
                <a href="<?= site_url('surat/' . $s['id'] . '/ubah') ?>" class="btn btn-soft btn-icon" title="Ubah"><i class="bi bi-pencil"></i></a>
                <form class="d-inline" method="post" action="<?= site_url('surat/' . $s['id'] . '/hapus') ?>" data-swal data-danger="1" data-icon="warning"
                      data-title="Hapus surat ini?" data-text="Surat dipindahkan ke tong sampah dan masih dapat dipulihkan." data-confirm-text="Ya, hapus">
                    <?= csrf_field() ?><button class="btn btn-soft btn-icon text-danger" title="Hapus"><i class="bi bi-trash3"></i></button></form>
                <?php endif ?>
            </td>
        </tr>
        <?php endforeach ?></tbody></table></div>
    <?php endif ?>
    <div class="panel-foot"><span class="small text-muted"><?= number_format($total) ?> surat ditemukan</span><?= $pager ?></div>
</div>
<?= $this->endSection() ?>
