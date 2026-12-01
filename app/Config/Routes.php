<?php

use CodeIgniter\Router\RouteCollection;

/** @var RouteCollection $routes */

// ---------- Publik ----------
$routes->get('/', static fn () => redirect()->to('/dashboard'));
$routes->get('masuk', 'Akun::masuk');
$routes->post('masuk', 'Akun::prosesMasuk');
$routes->get('captcha/tantangan', 'Akun::tantangan');
$routes->post('keluar', 'Akun::keluar');
$routes->get('install', 'Install::index');
$routes->post('install', 'Install::proses');
$routes->get('pembaruan', 'Pembaruan::index');
$routes->post('pembaruan', 'Pembaruan::jalankan');
$routes->get('aset/logo', 'Aset::logo');

// ---------- Wajib login (semua role) ----------
$routes->group('', ['filter' => 'auth'], static function (RouteCollection $routes) {
    $routes->get('dashboard', 'Dashboard::index');

    $routes->get('profil', 'Profil::index');
    $routes->post('profil', 'Profil::simpan');
    $routes->get('profil/password', 'Profil::password');
    $routes->post('profil/password', 'Profil::ubahPassword');

    $routes->get('notifikasi', 'Notifikasi::index');
    $routes->get('notifikasi/buka/(:num)', 'Notifikasi::buka/$1');
    $routes->post('notifikasi/baca-semua', 'Notifikasi::bacaSemua');

    // Surat (hak akses detail diperiksa di controller)
    $routes->get('surat', 'Surat::index');
    $routes->get('surat/(:num)', 'Surat::detail/$1');
    $routes->get('surat/(:num)/cetak', 'Surat::cetak/$1');

    // Lampiran
    $routes->get('lampiran/(:num)/unduh', 'Lampiran::unduh/$1');
    $routes->get('lampiran/(:num)/lihat', 'Lampiran::lihat/$1');

    // Disposisi
    $routes->get('disposisi', 'Disposisi::index');
    $routes->get('disposisi/(:num)', 'Disposisi::detail/$1');
    $routes->post('disposisi/(:num)/setujui', 'Disposisi::setujui/$1');
    $routes->post('disposisi/(:num)/tolak', 'Disposisi::tolak/$1');
    $routes->post('disposisi/(:num)/teruskan', 'Disposisi::teruskan/$1');
    $routes->post('disposisi/(:num)/selesai', 'Disposisi::selesai/$1');
    $routes->post('disposisi/(:num)/tarik', 'Disposisi::tarik/$1');
});

// ---------- Superadmin, admin, operator: kelola surat ----------
$routes->group('', ['filter' => 'auth:superadmin,admin,operator'], static function (RouteCollection $routes) {
    $routes->get('surat/tambah', 'Surat::tambah');
    $routes->post('surat/tambah', 'Surat::simpan');
    $routes->get('surat/(:num)/ubah', 'Surat::ubah/$1');
    $routes->post('surat/(:num)/ubah', 'Surat::perbarui/$1');
    $routes->post('surat/(:num)/hapus', 'Surat::hapus/$1');
    $routes->post('surat/(:num)/lampiran', 'Surat::tambahLampiran/$1');
    $routes->post('surat/(:num)/disposisi', 'Disposisi::buat/$1');
    $routes->post('lampiran/(:num)/hapus', 'Lampiran::hapus/$1');
});

// ---------- Superadmin & admin ----------
$routes->group('', ['filter' => 'auth:superadmin,admin'], static function (RouteCollection $routes) {
    $routes->get('pengguna', 'Pengguna::index');
    $routes->get('pengguna/tambah', 'Pengguna::tambah');
    $routes->post('pengguna/tambah', 'Pengguna::simpan');
    $routes->get('pengguna/(:num)/ubah', 'Pengguna::ubah/$1');
    $routes->post('pengguna/(:num)/ubah', 'Pengguna::perbarui/$1');
    $routes->post('pengguna/(:num)/aktif', 'Pengguna::aktif/$1');
    $routes->post('pengguna/(:num)/reset-password', 'Pengguna::resetPassword/$1');
    $routes->post('pengguna/(:num)/hapus', 'Pengguna::hapus/$1');

    $routes->get('kategori', 'Kategori::index');
    $routes->post('kategori', 'Kategori::simpan');
    $routes->post('kategori/(:num)/ubah', 'Kategori::perbarui/$1');
    $routes->post('kategori/(:num)/hapus', 'Kategori::hapus/$1');

    $routes->get('sampah', 'Sampah::index');
    $routes->post('sampah/(:segment)/(:num)/pulihkan', 'Sampah::pulihkan/$1/$2');
    $routes->post('sampah/(:segment)/(:num)/hapus', 'Sampah::hapusPermanen/$1/$2');

    $routes->get('audit-log', 'AuditLog::index');
    $routes->get('audit-log/ekspor', 'AuditLog::ekspor');

    $routes->get('laporan', 'Laporan::index');
    $routes->get('laporan/ekspor', 'Laporan::ekspor');
});

// ---------- Khusus superadmin ----------
$routes->group('', ['filter' => 'auth:superadmin'], static function (RouteCollection $routes) {
    $routes->get('backup', 'Backup::index');
    $routes->post('backup/buat', 'Backup::buat');
    $routes->get('backup/unduh/(:segment)', 'Backup::unduh/$1');
    $routes->post('backup/hapus/(:segment)', 'Backup::hapus/$1');
    $routes->post('backup/pulihkan/(:segment)', 'Backup::pulihkan/$1');

    $routes->get('migrasi', 'Migrasi::index');
    $routes->post('migrasi/jalankan', 'Migrasi::jalankan');

    $routes->get('pengaturan', 'Pengaturan::index');
    $routes->post('pengaturan', 'Pengaturan::simpan');
});
