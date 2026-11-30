# Sistem Monitoring Rencana Aksi — Perpres 41 Tahun 2026

Aplikasi web internal **Kementerian Koordinator Bidang Perekonomian RI** untuk pemantauan, pelaporan progres berkala, pengumpulan bukti dukung, verifikasi, dan rekapitulasi pelaksanaan Rencana Aksi Penguatan Logistik Nasional (Perpres Nomor 41 Tahun 2026).

## Tech Stack
- **Backend:** PHP `^8.2`, Laravel `^12.0`
- **Frontend:** Laravel Blade, Custom CSS Design System (`public/assets/css/`), Vanilla JavaScript
- **Database:** SQLite (default lokal) atau MySQL/PostgreSQL
- **Testing:** PHPUnit `^11.5`

## Prasyarat
- PHP ≥ 8.2 (ekstensi `pdo_sqlite`, `sqlite3`, `mbstring`, `openssl`, `fileinfo`, `xml`, `ctype`, `json`)
- Composer
- Node.js & npm (opsional untuk tooling Vite/concurrently)

## Instalasi & Menjalankan Lokal
```powershell
composer install
copy .env.example .env
New-Item -ItemType File -Path database\database.sqlite -Force
php artisan key:generate
php artisan migrate --seed
php artisan serve
```

> **Catatan:** Jika environment lokal memakai PHP 8.2/8.3 sementara `composer.lock` terkunci ke versi PHP lebih baru, jalankan `composer update`. Pastikan juga direktori `storage/framework/{views,sessions,cache/data}` tersedia.

## Manajemen Akun & Perintah CLI
Aplikasi tidak menyertakan akun default di dalam kode. Gunakan perintah Artisan berikut secara interaktif:

- **Buat akun Administrator pertama:**
  ```powershell
  php artisan renaksi:create-admin admin@kemenko.go.id
  ```
- **Sinkronkan akun Operator K/L Penanggung Jawab:**
  ```powershell
  php artisan renaksi:sync-operator-accounts
  ```
- **Reset kata sandi Administrator:**
  ```powershell
  php artisan renaksi:reset-admin-password admin@kemenko.go.id
  ```

Atau isi variabel lingkungan `RENASKI_ADMIN_EMAIL`, `RENASKI_ADMIN_PASSWORD`, dan `RENASKI_ADMIN_NAME` di `.env` sebelum menjalankan `php artisan db:seed`.

## Peran Pengguna
- **Administrator (`admin`):** Mengelola periode pelaporan & deadline Keluaran (individual/massal), meninjau laporan K/L, menetapkan progres resmi Keluaran, mengelola akun pengguna, serta memantau Jejak Audit.
- **Operator K/L (`operator`):** Melaporkan progres & mengunggah bukti dukung untuk Keluaran di mana instansinya menjadi Penanggung Jawab, serta melakukan review internal/diskusi untuk Keluaran terkait.
- **Pimpinan / Eksekutif (`viewer`):** Akses baca-saja ke Dashboard, Informasi, Monev, Rekapitulasi, Detail Keluaran, dan ekspor CSV tanpa hak ubah/submit.

## Pengujian
```powershell
php artisan test
```
