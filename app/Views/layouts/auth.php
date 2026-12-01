<?php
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
    <title><?= esc($this->renderSection('title')) ?> · <?= esc(setting('app_nama')) ?></title>
    <link rel="icon" href="<?= base_url('favicon.ico') ?>">
    <script src="<?= base_url('assets/js/theme.js') ?>"></script>
    <link rel="stylesheet" href="<?= base_url('assets/vendor/bootstrap/bootstrap.min.css') ?>">
    <link rel="stylesheet" href="<?= base_url('assets/vendor/bootstrap-icons/bootstrap-icons.min.css') ?>">
    <link rel="stylesheet" href="<?= base_url('assets/vendor/sweetalert2/sweetalert2.min.css') ?>">
    <link rel="stylesheet" href="<?= base_url('assets/css/app.css?v=1.1.0') ?>">
</head>
<body>
<div class="auth-tools"><button class="btn btn-soft btn-icon theme-toggle glass" type="button" data-theme-toggle aria-label="Ganti tema terang/gelap" title="Mode terang/gelap"><i class="bi bi-moon-stars theme-moon"></i><i class="bi bi-sun theme-sun"></i></button></div>
<div class="auth-wrap">
    <div class="auth-card glass <?= $this->renderSection('wide') ?>">
        <div class="text-center mb-3">
            <div class="auth-logo"><?php if ($logo): ?><img src="<?= site_url('aset/logo') ?>" alt=""><?php else: ?><i class="bi bi-envelope-paper-fill"></i><?php endif ?></div>
            <h1 class="h4 fw-bold text-navy mb-0"><?= esc(setting('app_nama')) ?></h1>
            <div class="text-muted small"><?= esc(setting('instansi_nama')) ?></div>
        </div>
        <?php if ($errors): ?><div class="alert alert-danger py-2"><ul class="mb-0 ps-3"><?php foreach ((array) $errors as $e): ?><li><?= esc($e) ?></li><?php endforeach ?></ul></div><?php endif ?>
        <?= $this->renderSection('content') ?>
    </div>
</div>
<?php if ($flash): ?><div id="flash" data-type="<?= esc($flash[0], 'attr') ?>" data-message="<?= esc($flash[1], 'attr') ?>" hidden></div><?php endif ?>
<script src="<?= base_url('assets/vendor/sweetalert2/sweetalert2.min.js') ?>"></script>
<script src="<?= base_url('assets/js/app.js?v=1.1.0') ?>"></script>
</body>
</html>
