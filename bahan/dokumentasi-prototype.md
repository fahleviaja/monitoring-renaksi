# DOKUMENTASI PURWARUPA ANTARMUKA (FRONTEND PROTOTYPE)
## Sistem Monitoring Rencana Aksi Perpres 41 Tahun 2026
**Kementerian Koordinator Bidang Perekonomian Republik Indonesia**

---

## 1. Ringkasan Eksekutif & Status Purwarupa

Purwarupa antarmuka (*UI/UX Frontend Prototype*) untuk **Sistem Monitoring Rencana Aksi Perpres 41 Tahun 2026** telah selesai diimplementasikan, diaudit secara menyeluruh, dan telah **disetujui oleh mentor/stakeholder**.

Purwarupa ini bertujuan untuk:
1. Menyediakan representasi visual interaktif sistem monitoring rencana aksi nasional yang profesional, formal, dan berorientasi data pemerintahan (*government enterprise*).
2. Memvalidasi alur navigasi dari login, dashboard analitik, pusat informasi regulasi/pedoman, hingga hierarki berjenjang Monitoring & Evaluasi. Struktur prototipe awal (**Strategi → Program → Output**) telah disesuaikan pada aplikasi Laravel dengan hierarki resmi (**Strategi → Sub Strategi (jika ada) → Program → Sasaran Program → Kegiatan → Keluaran**).
3. Mendemonstrasikan alur simulasi pengisian progres capaian, pengunggahan dokumen bukti dukung, pencatatan riwayat pembaruan, dan pembagian hak akses (*Admin Kemenko* vs *Operator K/L*).

> **Status Implementasi Laravel:**  
> Desain visual, warna, shell navigasi, dan alur UI prototype dipertahankan. Berkas HTML dan mock data prototype tetap tersedia sebagai acuan, tetapi angka progres, nama K/L simulasi, periode simulasi, dan keluaran mock tidak dipakai sebagai data resmi. Aplikasi memakai master hasil ekstraksi Lampiran Perpres; transaksi progres hanya berasal dari laporan pengguna dan persetujuan administrator.

---

## 2. Struktur Direktori Proyek

Prototype awal dibangun menggunakan HTML, CSS, dan Vanilla JavaScript. Aplikasi aktif saat ini telah menggunakan Laravel 12 dan Blade; berkas HTML/JavaScript prototype tetap dipertahankan sebagai referensi tampilan, bukan sebagai sumber progres resmi.

```
web/
├── assets/
│   ├── css/
│   │   ├── layout.css          # Tata letak shell: sidebar, topbar, responsive app-shell
│   │   └── main.css            # Design tokens, color palette, typography, komponen UI global
│   ├── img/                    # Aset grafis statis (placeholder)
│   └── js/
│       ├── data.js             # Repositori mock data terpusat, session management & persistence
│       └── sidebar.js          # Shared navigation, topbar, modal helper, toast & role switcher
├── bahan/                      # Direktori dokumen acuan & analisis
│   ├── aps.md                  # Spesifikasi kebutuhan teknis & fungsional acuan awal
│   ├── login.jpg               # Acuan visual desain halaman Login
│   ├── dashboard.jpg           # Acuan visual desain halaman Dashboard
│   ├── informasi.jpg           # Acuan visual desain halaman Pusat Informasi
│   ├── monev.jpg               # Acuan visual desain halaman Monitoring & Evaluasi
│   ├── dokumentasi-prototype.md       # Berkas ini (Dokumentasi lengkap purwarupa)
│   ├── analisis-kebutuhan-data.md     # Panduan inventarisasi & analisis data resmi
│   └── pertanyaan-konfirmasi-mentor.md # Daftar pertanyaan penentu sebelum desain database
├── index.html                  # Halaman Login & Demo Role Picker
├── dashboard.html              # Halaman Beranda / Dashboard Monitoring Eksekutif
├── informasi.html              # Halaman Pusat Informasi, Regulasi, Timeline & Dokumen
├── monev.html                  # Halaman Hierarki Monitoring & Evaluasi (Accordion)
└── output-detail.html          # Halaman Detail Output (Overview, Update, Bukti, Riwayat)
```

---

## 3. Rincian Halaman & Tujuan Penggunaan

### 3.1. Halaman Login (`index.html`)
- **Tujuan:** Gerbang masuk autentikasi pengguna dengan visual formal instansi Kementerian Koordinator Bidang Perekonomian.
- **Elemen Antarmuka:**
  - Header kartu login dengan logo kementerian dan judul sistem resmi.
  - Form input username dan password dengan fitur *show/hide password toggle*.
  - Tombol submit login simulasi dengan animasi proses loading.
  - Tautan "Lupa password" dengan dialog edukatif.
  - **Panel Demo Login:** 4 tombol jalan pintas peran (*Admin Kemenko, Operator Kemenhub, Operator Kemenkeu, Operator Kemenperin*) untuk demonstrasi instan satu klik.
  - Kredensial yang tertulis di halaman HTML lama hanya data simulasi prototype dan tidak berlaku untuk aplikasi Laravel.
  - Banner peringatan simulasi data.

### 3.2. Halaman Dashboard (`dashboard.html`)
- **Tujuan:** Pusat pemantauan eksekutif secara makro yang menampilkan indikator kinerja utama (KPI), grafik distribusi, dan aktivitas pembaruan terakhir.
- **Elemen Antarmuka:**
  - **Banner Sambutan Dinamis:** Menyesuaikan salam waktu (*Pagi/Siang/Sore/Malam*) dan memanggil nama pejabat/operator yang sedang login. Dilengkapi statistik mini (*avg progres, selesai, total output*) dan tombol aksi cepat (*Lihat Monev, Lihat Informasi*).
  - **Grid Kartu KPI:**
    - *Tampilan Admin:* 7 kartu metrik (Total Strategi, Total Program, Total Output, Rata-rata Progres, Selesai, Proses, Belum Lapor).
    - *Tampilan Operator:* Kartu terisolasi pada lingkup K/L yang bersangkutan.
  - **Bilah Grafik Analitik (3 Kolom):**
    1. *Progress per Strategi:* Bilah horizontal (*horizontal bar chart*) dengan gradien warna capaian.
    2. *Progress per K/L:* Bilah vertikal (*vertical bar chart*) capaian rata-rata tiap kementerian.
    3. *Distribusi Status Output:* Donut chart SVG interaktif dengan persentase di titik pusat dan legenda data.
  - **Tabel Aktivitas Pembaruan Terkini:** Menampilkan 5 transaksi pembaruan progres terakhir lengkap dengan status badge dan tanggal.
  - **Widget Informasi & Pengumuman:** Tautan cepat menuju pengumuman periode pelaporan terbaru.

### 3.3. Halaman Pusat Informasi (`informasi.html`)
- **Tujuan:** Media komunikasi kebijakan, sosialisasi periode pelaporan, pengunduhan pedoman resmi, dan transparansi lini masa evaluasi.
- **Elemen Antarmuka:**
  - **Kartu Pengumuman Utama (*Featured Card*):** Sorotan pengumuman pembukaan periode pelaporan Triwulan IV 2026 dengan latar belakang gradien navy.
  - **Filter Kategori Dinamis:** Tab filter kategori (*Semua, Pengumuman, Pedoman, Laporan, Regulasi*).
  - **Grid Kartu Artikel:** Kartu rangkuman informasi dengan kategori pill berwarna, tanggal publikasi, ringkasan isi, dan tombol "Baca Selengkapnya".
  - **Modal Detail Informasi:** Dialog popup yang menampilkan isi utuh pengumuman/pedoman saat kartu diklik.
  - **Timeline Monitoring Berjenjang:** Visualisasi tahapan pelaporan Q1 s.d. Q4 2026 dan Q1 2027 beserta status penyelesaiannya (*selesai, aktif, akan datang*).
  - **Daftar Unduhan Dokumen Resmi:** Daftar berkas rujukan (Perpres 41/2026, Panduan Teknis, Format SK Operator) dengan tombol unduh simulasi.

### 3.4. Halaman Monitoring & Evaluasi (`monev.html`)
- **Tujuan:** Inti operasional sistem untuk memantau pohon kinerja rencana aksi secara terstruktur.
- **Elemen Antarmuka:**
  - **Banner Peran Operator:** Menampilkan identitas instansi operator jika login bukan sebagai admin.
  - **Bilah Filter & Pencarian Multikriteria:**
    - Input pencarian langsung (*live search*) berbasis teks untuk nomor/nama strategi, program, maupun output.
    - Dropdown filter Strategi.
    - Dropdown filter K/L (terkunci otomatis pada instansi operator jika login sebagai operator).
    - Dropdown filter Status (*Semua, Selesai, Dalam Proses, Belum Dilaporkan*).
    - Tombol aksi masal: *Expand All*, *Collapse All*, dan *Reset Filter*.
  - **Bar Ringkasan Statistik:** Menghitung jumlah Strategi, Program, Output aktif, serta rincian jumlah status (*Selesai/Proses/Belum*) yang reaktif terhadap filter.
  - **Hierarki Monev Laravel mengikuti Lampiran Perpres:** Strategi → Sub Strategi (jika ada) → Program → Sasaran Program → Kegiatan → Keluaran. Penomoran dan nama Keluaran tidak dibuat apabila tidak tersedia sebagai identitas mandiri dalam dokumen sumber.

### 3.5. Halaman Detail Output (`output-detail.html`)
- **Tujuan:** Lembar kerja mendalam untuk satu output terpilih, mencakup riwayat rinci, formulir pemutakhiran data, dan repositori berkas bukti dukung.
- **Elemen Antarmuka:**
  - **Kartu Hero Output:** Breadcrumb hierarki lengkap, nomor & judul output, tag metadata (K/L, status, keberadaan bukti), angka capaian besar (font 40px), serta tanggal pembaruan terakhir.
  - **Sistem Tab (4 Panel):**
    1. **Tab 1: Overview:**
       - Kartu informasi output (target kinerja, satuan, volume, periode target, deskripsi).
       - Kartu institusi & hierarki (nama strategi & program induk, K/L penanggung jawab).
       - Kartu ringkasan progres & realisasi volume fisik terkini.
    2. **Tab 2: Update Progress:**
       - Sinkronisasi ganda input persentase (slider rentang 0–100% dan numeric input box).
       - Visualisasi perbandingan persentase lama vs persentase baru.
       - Pilihan periode pelaporan (Triwulan I s.d. IV).
       - Input realisasi volume fisik terhadap target.
       - Textarea uraian capaian (wajib diisi).
       - Textarea kendala/hambatan dan rencana tindak lanjut.
       - Tombol "Simpan Draft" dan "Kirim Update".
       - *Kondisi Pembatasan:* Jika dibuka oleh operator K/L lain, form berubah menjadi mode *Read-Only* dengan banner peringatan.
    3. **Tab 3: Bukti Dukung:**
       - Area seret-dan-lepas (*Drag & Drop Zone*) pengunggahan berkas simulasi dengan batasan format (*PDF, DOCX, XLSX, ZIP*).
       - Daftar dokumen terunggah dengan ikon jenis berkas berwarna, informasi ukuran, tanggal unggah, nama pengunggah.
       - Tombol simulasi unduh (*Download*) dan hapus berkas (*Delete*) disertai modal konfirmasi penghapusan permanen.
       - *Kondisi Pembatasan:* Area unggah dinonaktifkan dan tombol hapus disembunyikan jika diakses pada mode *Read-Only*.
    4. **Tab 4: Riwayat (*Timeline* Capaian):**
       - Garis waktu vertikal perubahan progres.
       - Menampilkan pill perubahan nilai (misal: `50% → 65% (+15%)`), identitas pengunggah, catatan uraian capaian, dan lampiran dokumen terkait.

---

## 4. Alur Pengguna & Struktur Navigasi (User Flow)

```
[ index.html ] (Login / Pilih Demo Role)
       │
       ▼
[ dashboard.html ] (Ringkasan KPI, Grafik, Aktivitas Terkini)
       ├─────────────────────────────────┬─────────────────────────────────┐
       ▼                                 ▼                                 ▼
[ informasi.html ]               [ monev.html ]                  [ Profile / Logout ]
- Detail Pengumuman (Modal)      - Filter & Live Search          - Ganti Peran Cepat
- Dokumen Unduhan (Toast)        - Hierarki Strategi             - Keluar Sistem (Index)
- Lini Masa Pelaporan              └─ Program
                                      └─ Output (Klik "Detail")
                                           │
                                           ▼
                                 [ output-detail.html ]
                                 - Tab 1: Ringkasan Output
                                 - Tab 2: Form Update Capaian (Kirim Update)
                                 - Tab 3: Upload/Hapus Bukti Dukung
                                 - Tab 4: Garis Waktu Riwayat Capaian
```

---

## 5. Komponen Antarmuka Pengguna (UI Component Library)

Purwarupa ini menggunakan komponen antarmuka yang seragam dan konsisten berdasarkan panduan desain `aps.md`:

| Komponen | Karakteristik & Penerapan | Berkas Sumber |
|---|---|---|
| **Sidebar** | Lebar 240px, warna tema Navy `#12345A`, logo placeholder, indikator halaman aktif dengan garis aksen biru, profil ringkas pengguna di bagian bawah, responsif menjadi mobile drawer (`< 768px`). | `assets/css/layout.css`, `assets/js/sidebar.js` |
| **Topbar** | Tinggi 64px, putih bersih dengan border bawah tipis, judul halaman, breadcrumb navigasi, pemilih peran cepat (*Role Switcher*), lonceng notifikasi interaktif, dan menu profil. | `assets/css/layout.css`, `assets/js/sidebar.js` |
| **KPI Card** | Kartu putih dengan garis aksen warna 3px di bagian bawah (Navy, Blue, Purple, Green, Yellow, Red), tipografi angka 28px tebal, ikon semantik berlatar lembut. | `assets/css/main.css`, `dashboard.html` |
| **Progress Bar** | Track abu-abu `#E2E8F0` dengan border-radius 100px. Warna dinamis otomatis berdasarkan persentase: Hijau (`100%`), Biru (`60-99%`), Kuning (`30-59%`), Merah (`0-29%`). | `assets/css/main.css`, `assets/js/sidebar.js` |
| **Status Badge** | Pil badge elegan dengan kontras teks dan latar belakang lembut: `badge-success` (Selesai), `badge-info` (Dalam Proses), `badge-neutral` (Belum Dilaporkan), `badge-danger` (Terlambat). | `assets/css/main.css`, `assets/js/data.js` |
| **Hierarchical Accordion** | Komponen bertingkat dengan header interaktif, chevron rotasi transisi 0.3s, dan pemisah visual tegas antar jenjang Strategi, Program, dan Output. | `monev.html` |
| **Interactive Tabs** | Bilah tab modern dengan garis bawah aksen aktif, indikator jumlah badge data, dan transisi pertukaran konten instan. | `output-detail.html` |
| **Toast System** | Notifikasi mengambang di pojok kanan bawah dengan ikon status, animasi slide-in/fade-out, dan auto-dismiss 3,5 detik. | `assets/css/main.css`, `assets/js/sidebar.js` |
| **Modal Dialog** | Overlay backdrop gelap dengan transisi halus, penutupan via tombol silang, tombol batal, klik luar overlay, atau tombol keyboard `Escape`. | `assets/css/main.css`, `assets/js/sidebar.js` |

---

## 6. Struktur Mock Data Saat Ini (`assets/js/data.js`)

Purwarupa saat ini mengoperasikan data simulasi terstruktur:

### 6.1. Pengguna & Peran (`USERS`)
- **Admin Kemenko Perekonomian:** Dr. Hendra Santoso (`admin.kemenko / admin123`), Unit: Kemenko Bidang Perekonomian.
- **Operator Kemenhub:** Budi Raharjo, S.T. (`op.kemenhub / pass123`), Unit: Biro Perencanaan Kemenhub.
- **Operator Kemenkeu:** Siti Rahayu, S.E., M.M. (`op.kemenkeu / pass123`), Unit: Biro Perencanaan Kemenkeu.
- **Operator Kemenperin:** Ahmad Fauzi, S.T., M.T. (`op.kemenperin / pass123`), Unit: Biro Perencanaan Kemenperin.

### 6.2. Cakupan Hierarki Rencana Aksi (`STRATEGI_DATA`)
1. **Strategi 1 — Penguatan Konektivitas dan Infrastruktur Nasional (Simulasi)**
   - *Program 1.1:* Peningkatan Kapasitas Jaringan Transportasi Laut dan Udara
     - Output 1.1.1: Pembangunan Terminal Peti Kemas Tahap II (Kemenhub - 65%)
     - Output 1.1.2: Peningkatan Kapasitas Bandara Internasional (Kemenhub - 35%)
     - Output 1.1.3: Penyusunan Regulasi Konektivitas Maritim (Kemenhub - 100%)
   - *Program 1.2:* Pengembangan Infrastruktur Logistik Terintegrasi
     - Output 1.2.1: Pembangunan Pusat Logistik Berikat Regional (Kemenkeu - 50%)
     - Output 1.2.2: Digitalisasi Sistem Kepabeanan CEISA 4.0 (Kemenkeu - 80%)
2. **Strategi 2 — Penguatan Daya Saing Industri dan Hilirisasi (Simulasi)**
   - *Program 2.1:* Hilirisasi Komoditas Mineral dan Pertanian
     - Output 2.1.1: Fasilitas Fiskal untuk Industri Smelter (Kemenkeu - 100%)
     - Output 2.1.2: Pembangunan Kawasan Industri Hilirisasi (Kemenperin - 20%)
   - *Program 2.2:* Penguatan Rantai Nilai Industri Manufaktur
     - Output 2.2.1: Peta Jalan Industri Tekstil dan Produk Tekstil (Kemenperin - 80%)
     - Output 2.2.2: Program Fasilitasi Ekspor Produk Manufaktur (Kemendag - 65%)
3. **Strategi 3 — Reformasi Kebijakan Fiskal dan Kemudahan Berusaha (Simulasi)**
   - *Program 3.1:* Reformasi Layanan Perizinan Terintegrasi
     - Output 3.1.1: Implementasi OSS Berbasis Risiko Lanjutan (Kemenkeu - 100%)
     - Output 3.1.2: Penyederhanaan Regulasi Sektor Investasi (Kemenkeu - 0%)

---

## 7. Simulasi Hak Akses & Mekanisme Penyimpanan Sesi

### 7.1. Aturan Peran (*Role Rules*)
1. **Admin Kemenko Perekonomian:**
   - Memiliki visibilitas 100% terhadap seluruh Strategi, Program, Output, dan instansi pelaksana.
   - Dashboard menampilkan agregat nasional (11 output, rata-rata progres nasional, seluruh grafik K/L).
   - Memiliki hak akses penuh untuk melakukan simulasi update progres dan manajemen bukti dukung pada output manapun.
2. **Operator Kementerian/Lembaga:**
   - Dashboard disaring khusus menampilkan metrik capaian kementerian terkait.
   - Filter K/L pada halaman Monev terkunci otomatis sesuai instansi operator.
   - Hanya memiliki hak akses ubah (*Edit Mode*) pada output miliknya.
   - Apabila membuka detail output milik kementerian lain, sistem mengaktifkan *Mode Lihat Saja (Read-Only)*.

### 7.2. Mekanisme State Persistence
Purwarupa dilengkapi modul penyimpanan sesi browser (`sessionStorage`):
- Kunci `simonev_strategi`: Menyimpan modifikasi progres dan volume output.
- Kunci `simonev_riwayat`: Menyimpan entri garis waktu pembaruan capaian.
- Kunci `simonev_bukti`: Menyimpan berkas bukti dukung baru atau menghapus berkas terhapus.
- Kunci `simonev_aktivitas`: Menyimpan catatan transaksi terbaru sehingga saat pengguna berpindah dari Detail Output kembali ke Dashboard atau Monev, seluruh angka, progress bar, dan tabel aktivitas terbarui secara konsisten tanpa reset.

---

## 8. Asumsi & Batasan Purwarupa Saat Ini

1. **Status Data:** Seluruh data program, target, angka persentase, dan nama output merupakan **DATA SIMULASI** murni untuk pengujian antarmuka.
2. **Unggah Berkas:** Berkas yang diunggah tidak dikirim ke server penyimpanan fisik, melainkan hanya diolah metadata-nya di memori frontend.
3. **Penyimpanan:** Data bertahan selama sesi browser (*sessionStorage*) aktif. Fitur `resetAllData()` tersedia jika ingin mengembalikan ke kondisi awal.
4. **Backend:** Purwarupa belum terhubung ke database SQL maupun REST API Laravel.
