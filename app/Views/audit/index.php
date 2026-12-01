<?= $this->extend('layouts/main') ?>
<?= $this->section('title') ?>Audit Log<?= $this->endSection() ?>
<?= $this->section('content') ?>
<div class="d-flex flex-wrap align-items-center gap-2 mb-3">
    <div><h1 class="page-title">Audit Log</h1><p class="page-sub">Jejak seluruh aksi pengguna dan sistem. Catatan tidak dapat diubah atau dihapus dari aplikasi.</p></div>
    <a class="btn btn-soft ms-auto" href="<?= site_url('audit-log/ekspor?' . http_build_query(array_filter($f))) ?>"><i class="bi bi-filetype-csv me-1"></i> Ekspor CSV</a>
</div>
<div class="panel">
    <form class="panel-head" method="get" action="<?= site_url('audit-log') ?>">
        <div class="input-icon flex-grow-1" style="min-width:200px"><i class="bi bi-search"></i><input type="search" class="form-control" name="q" value="<?= esc($f['q']) ?>" placeholder="Cari deskripsi, user, IP, ID…" maxlength="100"></div>
        <select name="modul" class="form-select w-auto"><option value="">Semua modul</option><?php foreach ($modulList as $m): ?><option <?= $f['modul'] === $m ? 'selected' : '' ?>><?= esc($m) ?></option><?php endforeach ?></select>
        <select name="aksi" class="form-select w-auto"><option value="">Semua aksi</option><?php foreach ($aksiList as $m): ?><option <?= $f['aksi'] === $m ? 'selected' : '' ?>><?= esc($m) ?></option><?php endforeach ?></select>
        <select name="role" class="form-select w-auto"><option value="">Semua role</option><?php foreach (\App\Libraries\Auth::ROLES as $k => $v): ?><option value="<?= $k ?>" <?= $f['role'] === $k ? 'selected' : '' ?>><?= $v ?></option><?php endforeach ?></select>
        <input class="form-control w-auto" name="user" value="<?= esc($f['user']) ?>" placeholder="username" maxlength="50" style="max-width:130px">
        <input type="date" class="form-control w-auto" name="dari" value="<?= esc($f['dari']) ?>"><input type="date" class="form-control w-auto" name="sampai" value="<?= esc($f['sampai']) ?>">
        <button class="btn btn-navy"><i class="bi bi-funnel"></i> Filter</button><?php if (array_filter($f)): ?><a class="btn btn-soft" href="<?= site_url('audit-log') ?>">Reset</a><?php endif ?>
    </form>
    <?php if (! $rows): ?><div class="empty"><i class="bi bi-shield"></i>Tidak ada catatan.</div><?php else: ?>
    <div class="table-responsive"><table class="table table-hover"><thead><tr><th>Waktu</th><th>User</th><th>Aksi</th><th>Modul</th><th>Deskripsi</th><th>IP</th></tr></thead><tbody>
    <?php foreach ($rows as $r): ?>
        <tr><td class="text-nowrap small"><?= tgl($r['created_at'], true) ?></td>
            <td><b><?= esc($r['username'] ?? 'sistem') ?></b><div class="small text-muted"><?= esc(role_label($r['role'])) ?></div></td>
            <td><span class="badge badge-navy"><?= esc($r['aksi']) ?></span></td><td><?= esc($r['modul']) ?><?= $r['target_id'] !== null ? ' <span class="text-muted small">#' . esc($r['target_id']) . '</span>' : '' ?></td>
            <td style="min-width:260px"><?= esc($r['deskripsi']) ?>
                <?php if ($r['data_lama'] || $r['data_baru']): ?><details><summary class="small">Detail perubahan</summary>
                    <?php if ($r['data_lama']): ?><div class="small text-muted mt-1">Sebelum</div><pre class="json"><?= esc(json_encode(json_decode($r['data_lama']), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)) ?></pre><?php endif ?>
                    <?php if ($r['data_baru']): ?><div class="small text-muted mt-1">Sesudah</div><pre class="json"><?= esc(json_encode(json_decode($r['data_baru']), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)) ?></pre><?php endif ?></details><?php endif ?></td>
            <td class="small text-nowrap"><?= esc($r['ip']) ?><div class="text-muted"><?= esc($r['method']) ?></div></td></tr>
    <?php endforeach ?></tbody></table></div><?php endif ?>
    <div class="panel-foot"><span class="small text-muted"><?= number_format($total) ?> catatan</span><?= $pager ?></div>
</div>
<?= $this->endSection() ?>
