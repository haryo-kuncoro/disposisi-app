<?php
$u      = auth_user();
$db     = db_connect();
$uid    = (int) ($u['id'] ?? 0);
$notifN = $uid ? $db->table('notifikasi')->where('user_id', $uid)->where('dibaca_at', null)->countAllResults() : 0;
$notifL = $uid ? $db->table('notifikasi')->where('user_id', $uid)->orderBy('id', 'DESC')->limit(5)->get()->getResultArray() : [];
$menunggu = $uid ? $db->table('disposisi')->where('kepada_id', $uid)->where('status', 'menunggu')->where('deleted_at', null)->countAllResults() : 0;
$logo = setting('logo');
$flash = null;
foreach (['success', 'error', 'warning', 'info'] as $t) {
    if ($m = session()->getFlashdata($t)) { $flash = [$t, $m]; break; }
}
$errors = session()->getFlashdata('errors');
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex,nofollow">
    <title><?= esc($this->renderSection('title') ?: 'Dashboard') ?> · <?= esc(setting('app_nama')) ?></title>
    <link rel="icon" href="<?= base_url('favicon.ico') ?>">
    <script src="<?= base_url('assets/js/theme.js') ?>"></script>
    <link rel="stylesheet" href="<?= base_url('assets/vendor/bootstrap/bootstrap.min.css') ?>">
    <link rel="stylesheet" href="<?= base_url('assets/vendor/bootstrap-icons/bootstrap-icons.min.css') ?>">
    <link rel="stylesheet" href="<?= base_url('assets/vendor/sweetalert2/sweetalert2.min.css') ?>">
    <link rel="stylesheet" href="<?= base_url('assets/css/app.css?v=1.1.0') ?>">
</head>
<body>
<div class="sidebar-backdrop"></div>
<aside class="sidebar">
    <a href="<?= site_url('dashboard') ?>" class="brand">
        <span class="brand-logo"><?php if ($logo): ?><img src="<?= site_url('aset/logo') ?>" alt=""><?php else: ?><i class="bi bi-envelope-paper-fill"></i><?php endif ?></span>
        <span><div class="brand-name"><?= esc(setting('app_nama')) ?></div><div class="brand-sub">Disposisi Surat &amp; Berkas</div></span>
    </a>

    <div class="nav-section">Utama</div>
    <a class="side-link <?= menu_active('dashboard') ?>" href="<?= site_url('dashboard') ?>"><i class="bi bi-speedometer2"></i> Dashboard</a>

    <div class="nav-section">Persuratan</div>
    <a class="side-link <?= menu_active('surat') ?>" href="<?= site_url('surat') ?>"><i class="bi bi-envelope-open"></i> Surat Masuk</a>
    <a class="side-link <?= menu_active('disposisi') ?>" href="<?= site_url('disposisi') ?>"><i class="bi bi-send-check"></i> Disposisi
        <?php if ($menunggu): ?><span class="badge bg-danger"><?= $menunggu ?></span><?php endif ?></a>

    <?php if (has_role('superadmin', 'admin')): ?>
    <div class="nav-section">Administrasi</div>
    <a class="side-link <?= menu_active('laporan') ?>" href="<?= site_url('laporan') ?>"><i class="bi bi-bar-chart-line"></i> Laporan</a>
    <a class="side-link <?= menu_active('pengguna') ?>" href="<?= site_url('pengguna') ?>"><i class="bi bi-people"></i> Pengguna</a>
    <a class="side-link <?= menu_active('kategori') ?>" href="<?= site_url('kategori') ?>"><i class="bi bi-tags"></i> Kategori Surat</a>
    <a class="side-link <?= menu_active('sampah') ?>" href="<?= site_url('sampah') ?>"><i class="bi bi-trash3"></i> Tong Sampah</a>
    <a class="side-link <?= menu_active('audit-log') ?>" href="<?= site_url('audit-log') ?>"><i class="bi bi-shield-check"></i> Audit Log</a>
    <?php endif ?>

    <?php if (has_role('superadmin')): ?>
    <div class="nav-section">Sistem</div>
    <a class="side-link <?= menu_active('backup') ?>" href="<?= site_url('backup') ?>"><i class="bi bi-database-down"></i> Backup Database</a>
    <a class="side-link <?= menu_active('migrasi') ?>" href="<?= site_url('migrasi') ?>"><i class="bi bi-arrow-repeat"></i> Migrasi Database</a>
    <a class="side-link <?= menu_active('pengaturan') ?>" href="<?= site_url('pengaturan') ?>"><i class="bi bi-gear"></i> Pengaturan</a>
    <?php endif ?>

    <div class="sidebar-foot">v1.1.0 · CodeIgniter <?= \CodeIgniter\CodeIgniter::CI_VERSION ?></div>
</aside>

<div class="main">
    <header class="topbar">
        <button class="btn btn-soft btn-icon d-lg-none" type="button" data-toggle-sidebar aria-label="Menu"><i class="bi bi-list fs-5"></i></button>
        <form class="search" action="<?= site_url('surat') ?>" method="get">
            <div class="input-icon"><i class="bi bi-search"></i>
                <input type="search" name="q" class="form-control form-control-sm" placeholder="Cari surat (perihal, nomor, asal)…" maxlength="100"></div>
        </form>
        <div class="ms-auto d-flex align-items-center gap-2">
            <button class="btn btn-soft btn-icon theme-toggle" type="button" data-theme-toggle aria-label="Ganti tema terang/gelap" title="Mode terang/gelap"><i class="bi bi-moon-stars theme-moon"></i><i class="bi bi-sun theme-sun"></i></button>
            <div class="dropdown">
                <button class="btn btn-soft btn-icon position-relative" data-bs-toggle="dropdown" data-bs-auto-close="outside" aria-label="Notifikasi">
                    <i class="bi bi-bell"></i>
                    <?php if ($notifN): ?><span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger"><?= $notifN > 9 ? '9+' : $notifN ?></span><?php endif ?>
                </button>
                <div class="dropdown-menu dropdown-menu-end p-0" style="width:340px;max-width:92vw">
                    <div class="d-flex align-items-center justify-content-between px-3 py-2 border-bottom"><b class="text-navy">Notifikasi</b><a href="<?= site_url('notifikasi') ?>" class="small">Lihat semua</a></div>
                    <?php if (! $notifL): ?><div class="empty py-4"><i class="bi bi-bell-slash"></i>Belum ada notifikasi</div><?php endif ?>
                    <?php foreach ($notifL as $n): ?>
                        <a class="dropdown-item notif-item <?= $n['dibaca_at'] ? '' : 'unread' ?>" href="<?= site_url('notifikasi/buka/' . $n['id']) ?>">
                            <div class="fw-600 small"><?= esc($n['judul']) ?></div>
                            <div class="small text-muted"><?= esc($n['pesan']) ?></div>
                            <div class="small text-muted"><?= waktu_lalu($n['created_at']) ?></div>
                        </a>
                    <?php endforeach ?>
                </div>
            </div>
            <div class="dropdown">
                <button class="btn p-0 d-flex align-items-center gap-2 border-0" data-bs-toggle="dropdown" aria-label="Menu pengguna">
                    <span class="avatar"><?= esc(strtoupper(mb_substr($u['nama'] ?? 'U', 0, 1))) ?></span>
                    <span class="d-none d-md-block text-start lh-sm"><span class="fw-600 d-block"><?= esc($u['nama'] ?? '') ?></span><small class="text-muted"><?= esc(role_label($u['role'] ?? '')) ?></small></span>
                    <i class="bi bi-chevron-down small text-muted d-none d-md-block"></i>
                </button>
                <ul class="dropdown-menu dropdown-menu-end">
                    <li><a class="dropdown-item" href="<?= site_url('profil') ?>"><i class="bi bi-person me-2"></i>Profil Saya</a></li>
                    <li><a class="dropdown-item" href="<?= site_url('profil/password') ?>"><i class="bi bi-key me-2"></i>Ganti Password</a></li>
                    <li><hr class="dropdown-divider"></li>
                    <li>
                        <form action="<?= site_url('keluar') ?>" method="post" data-swal data-title="Keluar dari aplikasi?" data-icon="question" data-confirm-text="Ya, keluar">
                            <?= csrf_field() ?><button class="dropdown-item text-danger" type="submit"><i class="bi bi-box-arrow-right me-2"></i>Keluar</button>
                        </form>
                    </li>
                </ul>
            </div>
        </div>
    </header>

    <main class="content">
        <?php if ($errors): ?>
            <div class="alert alert-danger"><b>Periksa kembali isian Anda:</b><ul class="mb-0 mt-1"><?php foreach ((array) $errors as $e): ?><li><?= esc($e) ?></li><?php endforeach ?></ul></div>
        <?php endif ?>
        <?= $this->renderSection('content') ?>
    </main>
    <div class="footer no-print">&copy; <?= date('Y') ?> <?= esc(setting('instansi_nama')) ?> · <?= esc(setting('app_nama')) ?></div>
</div>

<?php if ($flash): ?><div id="flash" data-type="<?= esc($flash[0], 'attr') ?>" data-message="<?= esc($flash[1], 'attr') ?>" hidden></div><?php endif ?>
<script src="<?= base_url('assets/vendor/bootstrap/bootstrap.bundle.min.js') ?>"></script>
<script src="<?= base_url('assets/vendor/sweetalert2/sweetalert2.min.js') ?>"></script>
<script src="<?= base_url('assets/js/app.js?v=1.1.0') ?>"></script>
</body>
</html>
