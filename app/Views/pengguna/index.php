<?= $this->extend('layouts/main') ?>
<?= $this->section('title') ?>Pengguna<?= $this->endSection() ?>
<?= $this->section('content') ?>
<div class="d-flex flex-wrap align-items-center gap-2 mb-3">
    <div><h1 class="page-title">Pengguna</h1><p class="page-sub">Kelola akun superadmin, admin, operator, dan pejabat.</p></div>
    <a href="<?= site_url('pengguna/tambah') ?>" class="btn btn-orange ms-auto"><i class="bi bi-person-plus me-1"></i> Tambah Pengguna</a>
</div>
<div class="panel">
    <form class="panel-head" method="get" action="<?= site_url('pengguna') ?>">
        <div class="input-icon flex-grow-1" style="min-width:220px"><i class="bi bi-search"></i>
            <input type="search" class="form-control" name="q" value="<?= esc($q) ?>" placeholder="Cari nama, username, email, jabatan, NIP…" maxlength="100"></div>
        <select name="role" class="form-select w-auto"><option value="">Semua role</option>
            <?php foreach (\App\Libraries\Auth::ROLES as $k => $v): ?><option value="<?= $k ?>" <?= $role === $k ? 'selected' : '' ?>><?= $v ?></option><?php endforeach ?></select>
        <button class="btn btn-navy"><i class="bi bi-funnel"></i> Filter</button>
        <?php if ($q || $role): ?><a class="btn btn-soft" href="<?= site_url('pengguna') ?>">Reset</a><?php endif ?>
    </form>
    <div class="table-responsive"><table class="table table-hover">
        <thead><tr><th>Pengguna</th><th>Role</th><th>Jabatan</th><th>Login Terakhir</th><th>Status</th><th></th></tr></thead><tbody>
        <?php foreach ($rows as $r): $diri = (int) $r['id'] === \App\Libraries\Auth::id(); ?>
        <tr>
            <td><div class="d-flex align-items-center gap-2"><span class="avatar"><?= esc(strtoupper(mb_substr($r['nama'], 0, 1))) ?></span>
                <div><div class="fw-600"><?= esc($r['nama']) ?><?= $diri ? ' <span class="badge badge-orange">Anda</span>' : '' ?></div><div class="small text-muted">@<?= esc($r['username']) ?><?= $r['email'] ? ' · ' . esc($r['email']) : '' ?></div></div></div></td>
            <td><?= badge($r['role'], 'role') ?></td>
            <td><?= esc($r['jabatan'] ?: '-') ?></td>
            <td class="small text-muted text-nowrap"><?= $r['last_login'] ? tgl($r['last_login'], true) : 'Belum pernah' ?></td>
            <td><?= (int) $r['is_active'] ? '<span class="badge badge-success">Aktif</span>' : '<span class="badge badge-secondary">Nonaktif</span>' ?>
                <?= ($r['locked_until'] && $r['locked_until'] > date('Y-m-d H:i:s')) ? '<span class="badge badge-danger">Terkunci</span>' : '' ?></td>
            <td class="text-end text-nowrap">
                <a href="<?= site_url('pengguna/' . $r['id'] . '/ubah') ?>" class="btn btn-soft btn-icon" title="Ubah"><i class="bi bi-pencil"></i></a>
                <form class="d-inline" method="post" action="<?= site_url('pengguna/' . $r['id'] . '/reset-password') ?>" data-swal data-icon="warning" data-title="Reset password?" data-text="Password sementara dibuat otomatis dan wajib diganti saat login." data-confirm-text="Ya, reset">
                    <?= csrf_field() ?><button class="btn btn-soft btn-icon" title="Reset password"><i class="bi bi-key"></i></button></form>
                <?php if (! $diri): ?>
                <form class="d-inline" method="post" action="<?= site_url('pengguna/' . $r['id'] . '/aktif') ?>" data-swal data-icon="question" data-title="<?= (int) $r['is_active'] ? 'Nonaktifkan akun?' : 'Aktifkan akun?' ?>" data-confirm-text="Ya">
                    <?= csrf_field() ?><button class="btn btn-soft btn-icon" title="<?= (int) $r['is_active'] ? 'Nonaktifkan' : 'Aktifkan' ?>"><i class="bi bi-toggle-<?= (int) $r['is_active'] ? 'on text-success' : 'off' ?>"></i></button></form>
                <form class="d-inline" method="post" action="<?= site_url('pengguna/' . $r['id'] . '/hapus') ?>" data-swal data-danger="1" data-icon="warning" data-title="Hapus pengguna?" data-text="Dipindahkan ke tong sampah dan dapat dipulihkan." data-confirm-text="Ya, hapus">
                    <?= csrf_field() ?><button class="btn btn-soft btn-icon text-danger" title="Hapus"><i class="bi bi-trash3"></i></button></form>
                <?php endif ?>
            </td>
        </tr>
        <?php endforeach ?>
        <?php if (! $rows): ?><tr><td colspan="6"><div class="empty"><i class="bi bi-people"></i>Tidak ada pengguna.</div></td></tr><?php endif ?>
        </tbody></table></div>
    <div class="panel-foot"><span class="small text-muted"><?= number_format($total) ?> pengguna</span><?= $pager ?></div>
</div>
<?= $this->endSection() ?>
