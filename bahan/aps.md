# PROJECT: SISTEM MONITORING RENCANA AKSI PERPRES 41 TAHUN 2026

## 1. ROLE

Bertindak sebagai Senior UI/UX Designer, Product Designer, Frontend Developer, dan System Analyst yang berpengalaman membuat aplikasi web enterprise, dashboard pemerintahan, sistem monitoring, serta aplikasi administrasi publik.

Buat sebuah website prototype profesional, modern, clean, formal, intuitif, dan siap dipresentasikan kepada pimpinan instansi pemerintahan.

Website ini bukan landing page marketing. Ini adalah aplikasi web internal untuk monitoring dan evaluasi pelaksanaan Rencana Aksi.

## 2. PROJECT OVERVIEW

Nama aplikasi:

Sistem Monitoring Rencana Aksi Perpres 41 Tahun 2026

Instansi:

Kementerian Koordinator Bidang Perekonomian Republik Indonesia.

Tujuan aplikasi:

- Memudahkan Kemenko Perekonomian memonitor pelaksanaan Rencana Aksi.
- Memudahkan Kementerian/Lembaga terkait melakukan update progres pelaksanaan.
- Memantau progres setiap Strategi, Program, dan Output.
- Menampilkan persentase progres.
- Menyediakan informasi bukti dukung.
- Menampilkan riwayat pembaruan progres.
- Memberikan dashboard monitoring secara terpusat.

Saat ini development masih berada pada tahap UI/UX PROTOTYPE.

## 3. DEVELOPMENT SCOPE

IMPORTANT:

Untuk tahap ini, fokus hanya pada FRONTEND/UI PROTOTYPE.

Jangan membuat:

- Database.
- Backend.
- API.
- Server-side authentication.
- Integrasi eksternal.
- Sistem upload file sesungguhnya.
- Sistem penyimpanan file sesungguhnya.

Semua data menggunakan dummy/mock data.

Namun seluruh tampilan dan interaksi harus dibuat seolah aplikasi nyata.

Jika project yang sedang dibuka sudah menggunakan Laravel, prioritaskan Blade, Tailwind CSS, dan JavaScript yang sesuai dengan struktur project.

Jika project belum memiliki framework, gunakan stack frontend yang ringan dan maintainable. Hindari menambahkan framework yang tidak diperlukan hanya demi prototype.

Struktur kode harus dirancang agar nantinya mudah diimplementasikan ulang ke Laravel.

## 4. DESIGN DIRECTION

Buat desain aplikasi dengan karakteristik:

- Government enterprise application.
- Modern.
- Professional.
- Minimalist.
- Clean.
- Trustworthy.
- Data-oriented.
- Formal tetapi tidak kaku.
- Mudah digunakan oleh pegawai pemerintahan.
- Desktop-first, tetapi responsive untuk tablet dan mobile.

Jangan membuat desain seperti website promosi, startup landing page, atau dashboard template generik.

### Color palette

Primary Navy: #12345A

Secondary Blue: #1D4E89

Accent Blue: #3184DB

Light Blue: #E9F2FB

Background: #F5F7FA

Surface: #FFFFFF

Border: #E2E8F0

Text Primary: #1F2937

Text Secondary: #64748B

Success: #16A34A

Warning: #F59E0B

Danger: #DC2626

### Typography

Gunakan Inter atau Plus Jakarta Sans.

Hierarki typography harus konsisten.

### UI styling

- Sidebar navigation.
- White cards.
- Thin borders.
- Subtle shadows.
- Border radius 10–14px.
- Consistent spacing.
- Lucide-style icons.
- Clean tables.
- Modern progress bars.
- Status badges.
- Professional charts.
- Clear visual hierarchy.

Hindari:

- Excessive gradients.
- Neon colors.
- Excessive animations.
- Glassmorphism.
- Oversized cards.
- Excessive empty spaces.
- Dense interfaces.
- Small unreadable text.

## 5. APP LAYOUT

Buat layout utama aplikasi berupa:

### Sidebar

- Logo placeholder instansi.
- Nama sistem.
- Home.
- Informasi.
- Monitoring & Evaluasi.
- User profile di bagian bawah.
- Logout.

Sidebar harus konsisten di seluruh halaman.

Boleh menggunakan collapsible sidebar jika implementasinya rapi.

### Topbar

- Breadcrumb.
- Page title jika diperlukan.
- Notification icon.
- Profile dropdown.
- Demo role selector untuk prototype.

### Main content

- Background abu-abu sangat terang.
- Konten berada di area utama.
- Responsive layout.

## 6. PAGES

Buat halaman berikut:

### PAGE 1: LOGIN

Desain halaman login profesional.

Isi:

- Logo placeholder Kementerian Koordinator Bidang Perekonomian.
- Nama sistem.
- Perpres 41 Tahun 2026.
- Username.
- Password.
- Show/hide password.
- Login button.
- Forgot password.
- Footer instansi.

Login bersifat simulasi frontend.

Sediakan demo login:

1. Admin Kemenko.
2. Operator Kementerian Perhubungan.
3. Operator Kementerian Keuangan.
4. Operator Kementerian Perindustrian.

Setelah memilih demo role atau melakukan login simulasi, pengguna masuk ke dashboard sesuai role.

### PAGE 2: HOME / DASHBOARD

Buat dashboard profesional dan informatif.

Header:

"Selamat Datang di Sistem Monitoring Rencana Aksi Perpres 41 Tahun 2026"

Subtitle:

"Dashboard monitoring pelaksanaan Rencana Aksi secara terintegrasi."

KPI cards:

- Total Strategi.
- Total Program.
- Total Output.
- Rata-rata Progres.

Tambahkan KPI:

- Output selesai.
- Output dalam proses.
- Output belum dilaporkan.

Buat chart:

1. Progress per Strategi menggunakan horizontal bar chart.
2. Progress per K/L.
3. Distribusi status progres menggunakan donut chart.

Buat tabel aktivitas terbaru:

- Aktivitas.
- K/L.
- Output.
- Persentase progres.
- Tanggal update.

Tambahkan quick action:

- Lihat Monev.
- Lihat Informasi.

Gunakan dummy data yang realistis dan konsisten.

### PAGE 3: INFORMASI

Buat information center.

Isi:

- Featured announcement.
- Pengumuman terbaru.
- Informasi umum.
- Pedoman pelaksanaan.
- Timeline monitoring.
- Dokumen informasi.

Setiap informasi memiliki:

- Judul.
- Kategori.
- Tanggal.
- Ringkasan.
- Tombol baca selengkapnya.

Klik informasi harus membuka detail halaman atau modal.

Buat tampilan profesional seperti portal informasi internal pemerintah.

### PAGE 4: MONITORING & EVALUASI

Ini adalah halaman utama sistem.

Struktur data resmi Lampiran Perpres:

STRATEGI
  → SUB STRATEGI (jika tercantum)
    → PROGRAM
      → SASARAN PROGRAM
        → KEGIATAN
          → KELUARAN
            → LAPORAN PROGRES
            → BUKTI DUKUNG

Buat tampilan hierarchical accordion atau expandable tree/table. Data transaksi laporan dan bukti dukung terpisah dari master Perpres.

Level 1: Strategi.

Level 2: Sub Strategi (opsional), lalu Program.

Level 3: Sasaran Program, Kegiatan, lalu Keluaran.

Setiap strategi menampilkan:

- Nomor strategi.
- Nama strategi.
- Ringkasan progres.
- Progress percentage.

Setiap program menampilkan:

- Nomor program.
- Nama program.
- Jumlah output.
- Progress program.

Setiap output menampilkan:

- Nomor output.
- Nama output.
- K/L penanggung jawab.
- Progress.
- Status.
- Last update.
- Status bukti dukung.
- Tombol detail.

Fitur UI:

- Search.
- Filter strategi.
- Filter K/L.
- Filter status.
- Expand all.
- Collapse all.
- Sorting.
- Pagination jika diperlukan.

Jangan membuat tampilan terlalu padat.

### PAGE 5: DETAIL OUTPUT

Ketika user mengklik output, tampilkan detail output dalam halaman khusus.

Header:

- Breadcrumb.
- Strategi.
- Program.
- Nama Output.
- Progress.
- Status.
- K/L penanggung jawab.

Gunakan tab:

1. Overview.
2. Update Progress.
3. Bukti Dukung.
4. Riwayat.

#### Tab Overview

Tampilkan:

- Informasi output.
- Deskripsi.
- Strategi.
- Program.
- Penanggung jawab.
- Target.
- Progress terkini.
- Status.
- Last updated.

#### Tab Update Progress

Buat form frontend:

- Persentase progres 0–100%.
- Slider progress.
- Numeric input.
- Periode pelaporan.
- Uraian capaian.
- Hambatan.
- Tindak lanjut.

Tombol:

- Simpan Draft.
- Kirim Update.

Semua interaksi bersifat simulasi frontend.

#### Tab Bukti Dukung

Buat UI upload file yang modern:

- Drag & drop area.
- Browse file.
- Daftar dokumen.
- Nama file.
- File type.
- Ukuran.
- Tanggal upload.
- Preview UI.
- Download button.
- Delete button dengan confirmation modal.

Upload file tidak perlu tersimpan di backend. Simulasikan menggunakan frontend state dan mock file metadata.

#### Tab Riwayat

Buat timeline update:

- Tanggal.
- Pengguna.
- Progress sebelumnya.
- Progress terbaru.
- Keterangan.
- Dokumen terkait.

## 7. ROLE SIMULATION

Buat role switcher untuk simulasi frontend.

Role:

### ADMIN KEMENKO

Dapat melihat seluruh strategi, program, output, seluruh K/L, progres, dan bukti dukung.

Dashboard admin menampilkan data keseluruhan.

### OPERATOR K/L

Dashboard hanya menampilkan output milik K/L yang sedang dipilih.

Operator dapat melakukan simulasi:

- Melihat output.
- Update progres.
- Mengisi uraian.
- Upload mock evidence.
- Melihat riwayat.

Sediakan demo role:

- Admin Kemenko Perekonomian.
- Kementerian Perhubungan.
- Kementerian Keuangan.
- Kementerian Perindustrian.

Role switcher hanya untuk prototype dan tidak dianggap sebagai security/authentication sungguhan.

## 8. MOCK DATA

Gunakan dummy data.

PENTING:

Semua data harus diberi label:

"DATA SIMULASI — Bukan data resmi Rencana Aksi Perpres 41 Tahun 2026."

Contoh:

Strategi 1 — Nama Strategi Simulasi.

Program 1 — Nama Program Simulasi.

Output 1 — Nama Output Simulasi.

Institusi:

- Kementerian Perhubungan.
- Kementerian Keuangan.
- Kementerian Perindustrian.
- Kementerian Perdagangan.

Progress:

0%, 20%, 35%, 50%, 65%, 80%, 100%.

Gunakan dummy data yang konsisten di seluruh dashboard, tabel, detail output, chart, dan aktivitas.

## 9. INTERACTIONS

Website tidak boleh menjadi static mockup.

Implementasikan interaksi frontend:

- Sidebar navigation.
- Active navigation state.
- Login simulation.
- Role switching.
- Dropdown.
- Search.
- Filter.
- Expand/collapse strategy.
- Expand/collapse program.
- Expand all.
- Collapse all.
- Tab navigation.
- Update progress form.
- Progress slider.
- Upload mock file.
- Delete file confirmation.
- Notification dropdown.
- Profile dropdown.
- Announcement detail.
- Modal.
- Toast notification.
- Breadcrumb navigation.

Semua tombol harus memiliki fungsi.

Jangan membuat tombol dekoratif yang tidak melakukan apa-apa.

Gunakan mock data dan frontend state.

## 10. UX REQUIREMENTS

- Navigation harus intuitif.
- User tidak boleh kebingungan mencari output.
- Hierarki Strategi → Sub Strategi (jika ada) → Program → Sasaran Program → Kegiatan → Keluaran harus jelas.
- Progress percentage harus mudah dibaca.
- Status harus menggunakan badge.
- Bukti dukung harus mudah ditemukan.
- Form harus nyaman digunakan.
- Confirmation dialog untuk aksi delete.
- Loading/success state dapat disimulasikan.
- Empty state jika data tidak tersedia.
- Responsive design.
- Accessibility: kontras warna, label input, keyboard navigation jika memungkinkan.

## 11. RESPONSIVE

Desktop:

- Full sidebar.
- Dashboard grid.
- Hierarchical table.

Tablet:

- Collapsible sidebar.
- Grid menyesuaikan.

Mobile:

- Sidebar menjadi drawer.
- KPI card menyesuaikan.
- Tabel diubah menjadi card/list.
- Form tetap mudah digunakan.
- Tidak ada horizontal overflow yang mengganggu.

## 12. CODE QUALITY

- Organize components.
- Jangan membuat seluruh aplikasi dalam satu file.
- Reusable components.
- Konsisten dengan design system.
- Pisahkan mock data.
- Pisahkan layout.
- Pisahkan page components.
- Hindari duplicate code.
- Gunakan naming yang jelas.
- Buat struktur yang mudah dikembangkan ke Laravel.

## 13. FINAL EXPECTATION

Hasil akhir harus terlihat seperti aplikasi monitoring pemerintah yang benar-benar siap digunakan dan dipresentasikan kepada pimpinan.

Prioritaskan:

1. UI yang profesional.
2. Hierarki data yang jelas.
3. Dashboard informatif.
4. Monitoring mudah digunakan.
5. Role simulation.
6. Detail output yang lengkap.
7. Interaksi frontend.
8. Responsive.
9. Konsistensi visual.
10. Maintainable code.

Jangan hanya membuat satu halaman dashboard.

Bangun prototype dengan keseluruhan flow aplikasi, mulai dari Login → Dashboard → Informasi → Monev → Detail Output → Update Progress → Bukti Dukung → Riwayat.

Sebelum menyelesaikan, pastikan seluruh navigasi dan tombol dapat digunakan, dummy data konsisten, tidak ada broken layout, dan semua halaman memiliki desain yang konsisten.

Gunakan kreativitas profesional untuk menyempurnakan UI tanpa mengubah konsep utama sistem.