# E-Disposisi — Aplikasi Disposisi Surat & Berkas (CodeIgniter 4.7)

Aplikasi web disposisi surat masuk dengan tema **light + navy-blue + orange** (glassmorphism ringan, tanpa animasi berat),
Bootstrap 5.3 + Bootstrap Icons + SweetAlert2 (semua aset **lokal**, tidak butuh CDN).

## Kebutuhan
- PHP **8.2+** (ekstensi: `intl`, `mbstring`, `mysqli`, `fileinfo`, `curl`)
- MySQL 5.7+ / MariaDB 10.4+
- Apache (mod_rewrite) atau Nginx. `vendor/` sudah disertakan, `composer install` tidak wajib.

## Instalasi (tanpa `php spark migrate`)
1. Upload & ekstrak. Arahkan *document root* ke folder `public/`.
   Jika hosting tidak memungkinkan, `.htaccess` di root sudah mengarahkan ke `public/` dan memblokir `app/`, `vendor/`, `writable/`.
2. Buat database kosong, salin `.env.example` → `.env`, isi `app.baseURL`, `database.default.*`.
   Disarankan isi `app.installKey` dengan kata sandi acak.
3. Buka `https://domain-anda/install` → isi data superadmin → **Pasang Aplikasi**.
   Tabel dibuat otomatis lewat migrasi. Halaman ini terkunci otomatis setelah ada user.
4. Pastikan folder `writable/` dapat ditulis web server (`chmod -R 775 writable`).

## Role & Hak Akses
| Role | Kemampuan |
|---|---|
| **superadmin** | Semua fitur + backup/restore, migrasi, pengaturan, hapus permanen, melihat surat rahasia |
| **admin** | Kelola pengguna (selain superadmin), kategori, laporan, tong sampah (pulihkan), audit log, surat |
| **operator** | Catat surat & unggah berkas, membuat disposisi awal, menerima disposisi |
| **pejabat** | Menerima disposisi: **setujui / tolak / teruskan / selesaikan**; hanya melihat surat yang melibatkannya |

## Fitur
- Surat masuk: nomor agenda otomatis, kategori, sifat (biasa/penting/segera/rahasia), banyak lampiran, pencarian + filter + pagination.
- Disposisi: banyak penerima, instruksi standar, prioritas, batas waktu (penanda terlambat), catatan.
  Penerima dapat **Setujui** (catatan opsional), **Tolak** (alasan wajib), **Teruskan** ke penerima lain (berantai), lalu **Tandai Selesai** dengan laporan.
  Pengirim dapat **menarik kembali** disposisi yang belum direspon. Semua konfirmasi memakai SweetAlert.
- Status surat dihitung otomatis dari seluruh alur disposisi; riwayat/alur ditampilkan sebagai timeline.
- Notifikasi dalam aplikasi, lembar disposisi siap cetak, laporan per periode + ekspor CSV.
- **Tong sampah** (surat, disposisi, lampiran, pengguna, kategori): pulihkan atau hapus permanen (superadmin).
- **Audit log** lengkap: login/logout/gagal, tambah/ubah/hapus/pulihkan (dengan data sebelum–sesudah), unduh/lihat berkas, disposisi, backup, migrasi; filter + ekspor CSV.
- **Backup database** murni PHP (tanpa mysqldump): buat, unduh, hapus, **restore** (dengan konfirmasi ketik `PULIHKAN` + backup pengaman otomatis).
- **Migrasi database lewat browser** (menu *Migrasi Database*), backup otomatis sebelum migrasi. Jalur darurat `/pembaruan` memakai `app.migrationKey`.
- **Mode terang/gelap**: tombol di pojok atas (ikut preferensi sistem secara default, pilihan diingat per browser, tanpa kilatan saat halaman dimuat).
- **Verifikasi "Saya bukan robot"** di halaman login: kotak centang dengan proof-of-work SHA-256 yang diverifikasi ulang server (sekali pakai, ada batas waktu, honeypot). Harus selesai sebelum kredensial diperiksa. Mandiri — tanpa layanan pihak ketiga. Ini penghalang bot otomatis, bukan pengganti reCAPTCHA/Turnstile; tetap ditambah penguncian akun dan throttle per-IP.
- Pengaturan: nama aplikasi, instansi, alamat/telp (kop cetak), prefix agenda, batas upload, logo.

## Keamanan
- Seluruh query memakai Query Builder/parameter terikat (anti SQL injection); semua output di-escape (anti XSS); CSRF aktif global.
- Header keamanan (CSP tanpa inline script, X-Frame-Options, nosniff, no-store), session di-regenerate saat login.
- Password di-hash (bcrypt/`PASSWORD_DEFAULT`), kebijakan password kuat, kunci akun 15 menit setelah 5 kali gagal, throttle per-IP.
- **Berkas di `writable/uploads`** (di luar webroot): whitelist ekstensi + verifikasi MIME asli + signature, nama simpan acak tanpa ekstensi,
  hanya dilayani lewat controller setelah cek hak akses terhadap surat induk. Surat "rahasia" hanya untuk pembuat, pihak terlibat, dan superadmin.
- Redirect hanya internal, ekspor CSV anti formula-injection.

## Memperbarui ke versi baru
1. Upload kode baru (**jangan** timpa `.env` dan isi `writable/`).
2. Login superadmin → menu **Migrasi Database** → **Jalankan Migrasi**.
   (Dashboard superadmin menampilkan peringatan bila ada migrasi tertunda.)

## Catatan
- Untuk PHP: pastikan `upload_max_filesize` & `post_max_size` ≥ batas upload di Pengaturan.
- Backup/restore bawaan khusus MySQL/MariaDB. Simpan salinan backup di luar server secara berkala.
- Jadwal backup otomatis dapat dibuat dengan cron yang memanggil skrip sendiri; fitur ini sengaja tidak diaktifkan agar tidak bergantung pada cron hosting.
