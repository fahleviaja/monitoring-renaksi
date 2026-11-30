# Sistem Monitoring Rencana Aksi — Perpres 41 Tahun 2026

Aplikasi web internal **Kementerian Koordinator Bidang Perekonomian RI** untuk pemantauan, pelaporan progres berkala, pengumpulan bukti dukung, verifikasi, dan rekapitulasi pelaksanaan **Rencana Aksi Penguatan Logistik Nasional** (Peraturan Presiden Nomor 41 Tahun 2026).

---

## Fitur Utama

- **Dashboard Eksekutif (`/dashboard`)**
  - Ringkasan indikator utama (KPI) pelaksanaan Rencana Aksi.
  - Grafik tren realisasi kumulatif bulanan per tahun pelaporan, distribusi status pelaksanaan, serta capaian per Strategi dan Kementerian/Lembaga (K/L) Penanggung Jawab.
  - Ringkasan aktivitas pelaporan, verifikasi, dan diskusi terbaru.
- **Informasi & Hierarki Rencana Aksi (`/informasi`)**
  - Penelusuran hierarki Strategi, Sub-Strategi, Program, Sasaran Program, Kegiatan, dan Keluaran.
  - Akses unduh dokumen Perpres 41 Tahun 2026 (`/informasi/perpres-41-2026`).
- **Monitoring & Evaluasi (`/monev`, `/outputs/{output}`)**
  - Penyampaian laporan progres berkala oleh Operator K/L Penanggung Jawab beserta unggah, pratinjau/unduh, dan pengelolaan bukti dukung.
  - Alur review internal K/L, verifikasi/persetujuan laporan oleh Administrator Kemenko, serta penetapan progres resmi per periode.
  - Forum diskusi pada setiap Keluaran lengkap dengan dukungan lampiran berkas.
  - Ekspor data monitoring ke format CSV (`/monev/export`).
- **Rekapitulasi (`/rekap`)**
  - Rekapitulasi capaian resmi per periode bulanan/triwulanan pada tahun terpilih beserta ekspor CSV (`/rekap/export`).
- **Administrasi Sistem (`/admin/*`)**
  - **Periode Pelaporan (`/admin/periods`):** Pengelolaan periode bulanan, buka/tutup periode, serta penjadwalan tenggat Keluaran secara individual maupun massal.
  - **Manajemen Pengguna (`/admin/users`):** Pengelolaan akun pengguna, aktivasi/nonaktifasi akun, reset kata sandi, dan sinkronisasi akun K/L Penanggung Jawab.
  - **Jejak Audit (`/admin/audit-logs`):** Pencatatan riwayat aktivitas penting sistem (`AuditEvent`).
- **Keamanan & Kontrol Akses**
  - Pembatasan akses berdasarkan peran (`admin`, `operator`, `viewer`) serta cakupan instansi (`Penanggung Jawab` dan `Instansi Terkait`).
  - Rate limiting untuk login dan reset kata sandi, serta mekanisme wajib ganti kata sandi awal setelah reset/pembuatan akun.

---

## Peran Pengguna

| Peran | Kode | Hak Akses Utama |
|---|---|---|
| **Administrator Kemenko** | `admin` | Mengelola periode pelaporan & tenggat Keluaran (individual/massal), meninjau laporan K/L, menetapkan progres resmi Keluaran, mengelola akun pengguna, serta memantau Jejak Audit. |
| **Operator K/L** | `operator` | Melaporkan progres & mengunggah bukti dukung untuk Keluaran di mana instansinya menjadi Penanggung Jawab, melakukan review internal, serta berpartisipasi dalam diskusi Keluaran sesuai cakupan instansinya. |
| **Pimpinan / Eksekutif** | `viewer` | Akses baca-saja (*read-only*) ke Dashboard, Informasi, Monev, Rekapitulasi, Detail Keluaran, dan ekspor CSV tanpa hak ubah atau kirim laporan. |

---

## Tech Stack

- **Backend:** PHP `^8.2`, Laravel `^12.0`
- **Frontend:** Laravel Blade, Custom CSS Design System (`public/assets/css/`), Vanilla JavaScript
- **Database:** SQLite (default lokal) atau MySQL / PostgreSQL
- **Tooling & Testing:** Vite `^6.0`, PHPUnit `^11.5`

---

## Struktur Direktori Utama

```text
monitoring-renaksi/
├── app/
│   ├── Http/Controllers/      # Controller Dashboard, Informasi, Monev, Rekap, Output, Admin, Auth
│   ├── Models/                # Model hierarki Perpres, User, Institution, ProgressReport, AuditEvent, dll.
│   ├── Policies/              # Kebijakan otorisasi akses Keluaran
│   └── Services/              # Layanan agregasi MonitoringData & provisioning akun K/L
├── database/
│   ├── migrations/            # Skema tabel master regulasi, transaksi monev, multi-PJ, diskusi
│   └── seeders/               # PerpresMasterSeeder & DatabaseSeeder
├── public/assets/             # CSS (main.css, layout.css), JS (sidebar.js, data.js), dan aset gambar/ikon
├── resources/views/           # Template Blade (auth, layouts, dashboard, informasi, monev, rekap, outputs, admin)
├── routes/
│   ├── web.php                # Definisi rute web aplikasi
│   └── console.php            # Perintah CLI Artisan khusus sistem (renaksi:*)
└── tests/Feature/             # Pengujian autentikasi, otorisasi, manajemen akun, dan fitur sistem
```

---

## Prasyarat

- PHP `>= 8.2` (ekstensi `pdo_sqlite`, `sqlite3`, `mbstring`, `openssl`, `fileinfo`, `xml`, `ctype`, `json`)
- Composer
- Node.js & npm (opsional, untuk tooling Vite / `composer run dev`)

---

## Instalasi & Menjalankan Lokal

```powershell
composer install
copy .env.example .env
New-Item -ItemType File -Path database\database.sqlite -Force
php artisan key:generate
php artisan migrate --seed
php artisan serve
```

> **Catatan:**
> - Jika environment lokal memakai PHP 8.2/8.3 sementara `composer.lock` terkunci ke versi PHP lebih baru, jalankan `composer update`.
> - Pastikan direktori `storage/framework/views`, `storage/framework/sessions`, dan `storage/framework/cache/data` tersedia dan dapat ditulis.
> - Pada mode non-produksi, `DatabaseSeeder` dapat memanfaatkan variabel lingkungan `RENASKI_ADMIN_EMAIL`, `RENASKI_ADMIN_PASSWORD`, dan `RENASKI_ADMIN_NAME` di `.env` saat menjalankan `php artisan db:seed` (atau fallback dev lokal jika tidak disetel). Di lingkungan produksi, selalu buat akun administrator secara eksplisit melalui CLI atau `.env`.

---

## Manajemen Akun & Perintah CLI

Gunakan perintah Artisan berikut secara interaktif di terminal:

- **Buat akun Administrator baru:**
  ```powershell
  php artisan renaksi:create-admin admin@kemenko.go.id
  ```
- **Sinkronkan akun Operator K/L Penanggung Jawab:**
  ```powershell
  php artisan renaksi:sync-operator-accounts
  ```
- **Reset kata sandi Administrator yang sudah ada:**
  ```powershell
  php artisan renaksi:reset-admin-password admin@kemenko.go.id
  ```

---

## Pengujian

Jalankan seluruh suite pengujian PHPUnit dengan:

```powershell
php artisan test
```
