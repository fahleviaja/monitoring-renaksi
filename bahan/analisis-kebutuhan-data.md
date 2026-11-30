# PANDUAN ANALISIS KEBUTUHAN DATA RESMI
## Sistem Monitoring Rencana Aksi Perpres 41 Tahun 2026
**Kementerian Koordinator Bidang Perekonomian Republik Indonesia**

---

## 1. Pendahuluan

Dokumen ini menjadi **panduan inventarisasi dan validasi data** untuk Peraturan Presiden Nomor 41 Tahun 2026. Lampiran PDF resmi telah tersedia dan ditelaah; status parameter berikut diperbarui berdasarkan temuan dokumen, sedangkan keputusan operasional yang tidak ditentukan Perpres tetap dinyatakan sebagai asumsi atau belum diketahui.

Tujuan dokumen ini adalah:
1. Memastikan bahwa setiap elemen data yang diterima dari instansi resmi dapat dipetakan secara akurat ke dalam arsitektur aplikasi tanpa merombak konsep desain antarmuka yang telah disetujui.
2. Mengidentifikasi batasan antara kebutuhan yang telah pasti, asumsi teknis yang sedang berjalan, dan parameter yang belum dapat dipastikan sebelum dokumen resmi diperiksa.
3. Menjadi acuan verifikasi sebelum tim melangkah ke perancangan skema basis data (*Database Schema*) dan backend Laravel.

---

## 2. Klasifikasi Status Kebutuhan Data

Setiap parameter informasi di dalam dokumen ini diklasifikasikan ke dalam 3 (tiga) kategori status:
- **`[TERKONFIRMASI]`**: Kebutuhan telah terkonfirmasi secara tegas dari spesifikasi proyek (`aps.md`), visualisasi desain, dan persetujuan mentor.
- **`[ASUMSI]`**: Kebutuhan saat ini diimplementasikan berdasarkan praktik terbaik (*best practices*) sistem monitoring pemerintahan, namun masih membutuhkan konfirmasi legal/operasional.
- **`[BELUM DIKETAHUI]`**: Parameter yang format, aturan bisnis, dan strukturnya belum dapat dipastikan karena dokumen data resmi belum diterima.

---

## 3. Matriks Inventarisasi Parameter Kebutuhan Data

### 3.1. Hierarki Strategi, Program, dan Output

| No | Parameter Data | Deskripsi yang Harus Diperiksa | Klasifikasi | Catatan Teknis & Acuan Prototipe |
|---|---|---|---|---|
| 1.1 | **Struktur Pohon Resmi** | Struktur hierarki pada Lampiran Perpres. | **`[TERKONFIRMASI]`** | `Strategi → Sub Strategi (jika tercantum) → Program → Sasaran Program → Kegiatan → Keluaran`; transaksi monitoring disimpan terpisah. |
| 1.2 | **Kegiatan dan Keluaran** | Menentukan jenjang setelah Sasaran Program. | **`[TERKONFIRMASI]`** | Lampiran memisahkan Kegiatan dari Keluaran; bukan struktur sub-output buatan aplikasi. |
| 1.3 | **Jumlah Entitas Resmi** | Jumlah entitas dalam Lampiran Perpres 41/2026. | **`[TERKONFIRMASI]`** | Hasil inventarisasi: 3 Strategi, 2 Sub Strategi, 24 Program, 40 Sasaran Program, 94 Kegiatan, dan 180 Keluaran. |
| 1.4 | **Sistem Penomoran Hirarkis** | Format nomor entitas resmi yang tersedia. | **`[TERKONFIRMASI]`** | Kode Kegiatan dipertahankan bersama konteks parent; nomor Kegiatan dapat berulang antar-Sub Strategi. Keluaran tidak diberi kode sintetis untuk tampilan resmi. |

---

### 3.2. Pengidentifikasi & Deskripsi Output

| No | Parameter Data | Deskripsi yang Harus Diperiksa | Klasifikasi | Catatan Teknis & Acuan Prototipe |
|---|---|---|---|---|
| 2.1 | **Kodefikasi Unik Keluaran** | Apakah Lampiran memberi kode identitas mandiri untuk setiap Keluaran. | **`[TERKONFIRMASI]`** | Keluaran dikenali sebagai record database internal dan ditautkan pada Kegiatan; ID internal tidak ditampilkan sebagai kode resmi. |
| 2.2 | **Nomenklatur Output** | Nama resmi output sesuai kalimat legal peraturan perundangan. | **`[TERKONFIRMASI]`** | Pada purwarupa ditampilkan pada judul kartu hero dan baris tabel Monev. |
| 2.3 | **Deskripsi / Ruang Lingkup** | Penjelasan definisi operasional dari output yang diharapkan terwujud. | **`[TERKONFIRMASI]`** | Ditampilkan pada Tab 1 (Overview) pada `output-detail.html`. |
| 2.4 | **Kategori / Karakteristik Output** | Pengelompokan output (misal: *Infrastruktur Fisik, Regulasi/Kebijakan, Layanan Publik, Sistem Informasi*). | **`[ASUMSI]`** | Sangat berguna untuk filter analitik dashboard, namun belum ada pembagian resmi di dokumen acuan saat ini. |

---

### 3.3. Kepemilikan & Tanggung Jawab K/L

| No | Parameter Data | Deskripsi yang Harus Diperiksa | Klasifikasi | Catatan Teknis & Acuan Prototipe |
|---|---|---|---|---|
| 3.1 | **Instansi Penanggung Jawab** | Menyimpan seluruh instansi yang tercantum pada kolom Penanggung Jawab. | **`[TERKONFIRMASI]`** | Skema many-to-many; hasil ekstraksi sementara menunjukkan beberapa Keluaran memiliki lebih dari satu Penanggung Jawab. |
| 3.2 | **Keluaran Lintas Instansi** | Mengakomodasi beberapa instansi Penanggung Jawab pada satu Keluaran. | **`[TERKONFIRMASI]`** | Ada 9 Keluaran dengan lebih dari satu Penanggung Jawab pada hasil parsing; pemetaan setiap relasi masih harus diverifikasi terhadap PDF. |
| 3.3 | **Instansi Terkait** | Memisahkan relasi "Instansi Terkait" dari "Penanggung Jawab". | **`[TERKONFIRMASI]`** | Instansi Terkait tidak otomatis memperoleh izin melihat atau mengubah laporan. Relasi tulis hanya Penanggung Jawab yang diverifikasi admin. |
| 3.4 | **Level Unit Kerja Pelaksana** | Apakah pelaporan dilakukan di tingkat Kementerian (Biro Perencanaan) atau tingkat Eselon I (Ditjen/Badan)? | **`[ASUMSI]`** | Prototipe saat ini memetakan pengguna ke tingkat Kementerian (*Kemenhub, Kemenkeu, Kemenperin*). |

---

### 3.4. Indikator, Target, Satuan, dan Periode Pelaporan

| No | Parameter Data | Deskripsi yang Harus Diperiksa | Klasifikasi | Catatan Teknis & Acuan Prototipe |
|---|---|---|---|---|
| 4.1 | **Uraian Keluaran** | Nomenklatur output dan target sebagaimana tertulis pada Lampiran. | **`[TERKONFIRMASI]`** | Uraian dan target dipertahankan sebagai teks sumber; tidak semua Keluaran memiliki indikator, angka volume, dan satuan terstruktur yang seragam. |
| 4.2 | **Volume / Besaran Target** | Apakah target dapat dipisahkan menjadi angka dan satuan secara seragam. | **`[BELUM DIKETAHUI]`** | Target tetap disimpan apa adanya sebagai teks; belum diparsing menjadi volume/satuan karena format tahunan dan uraian bervariasi. |
| 4.3 | **Satuan Ukuran (*Unit*)** | Satuan resmi target bila dinyatakan di uraian Keluaran. | **`[BELUM DIKETAHUI]`** | Jangan menyimpulkan satuan dari angka di teks tanpa validasi. |
| 4.4 | **Target Waktu Penyelesaian** | Teks batas waktu/target tahunan di kolom Perpres. | **`[TERKONFIRMASI]`** | Disimpan verbatim dari kolom target waktu dan tidak digunakan sebagai periode pelaporan. |
| 4.6 | **Periode Pelaporan** | Siklus serta rentang pelaporan berkala. | **`[BELUM DIKETAHUI]`** | Dibuat dan dibuka/ditutup terpisah oleh admin; Perpres tidak dijadikan dasar untuk mengarang siklus triwulanan. |
| 4.5 | **Nilai Awal (*Baseline*)** | Keberadaan data capaian tahun sebelumnya sebagai titik tolak monitoring. | **`[BELUM DIKETAHUI]`** | Perlu dipastikan apakah lampiran Perpres memiliki kolom baseline tahun 2025/sebelumnya. |

---

### 3.5. Data Progres & Realisasi Kinerja

| No | Parameter Data | Deskripsi yang Harus Diperiksa | Klasifikasi | Catatan Teknis & Acuan Prototipe |
|---|---|---|---|---|
| 5.1 | **Persentase Capaian (0–100%)** | Nilai kemajuan output yang ditampilkan di seluruh bilah progress bar dan kartu KPI. | **`[TERKONFIRMASI]`** | Parameter utama yang disinkronkan di seluruh halaman aplikasi. |
| 5.2 | **Metode Penentuan Progres** | Apakah persentase diisi **manual** berdasarkan estimasi profesional operator atau **dihitung otomatis** dari rumus $\frac{\text{Realisasi}}{\text{Target}} \times 100\%$? | **`[ASUMSI]`** | Prototipe saat ini menyediakan input manual slider + realisasi volume independen karena untuk output kebijakan/regulasi persentase sulit dihitung murni dari rumus volume. |
| 5.3 | **Sifat Akumulasi Data** | Apakah progres bersifat akumulatif tahun jamak (*Cumulative*) atau dihitung berkala per triwulan (*Incremental*)? | **`[BELUM DIKETAHUI]`** | Menentukan apakah pelaporan Triwulan II menggantikan Triwulan I atau berdiri sendiri. |
| 5.4 | **Rumus Agregasi Program & Strategi** | Formula menghitung progres Program dan Strategi: apakah rata-rata aritmatika sederhana atau ada sistem pembobotan (*weight factor*) per output? | **`[ASUMSI]`** | Prototipe saat ini menggunakan rata-rata aritmatika sederhana antar output anak. |

---

### 3.6. Persyaratan Bukti Dukung (*Supporting Evidence*)

| No | Parameter Data | Deskripsi yang Harus Diperiksa | Klasifikasi | Catatan Teknis & Acuan Prototipe |
|---|---|---|---|---|
| 6.1 | **Kewajiban Bukti Dukung** | Apakah bukti wajib dilampirkan pada setiap laporan. | **`[BELUM DIKETAHUI]`** | Fitur unggah tersedia, tetapi aplikasi tidak mewajibkan lampiran pada setiap laporan sebelum ada keputusan pemilik kebijakan. |
| 6.2 | **Format Berkas yang Diakui** | Ekstensi berkas resmi yang diizinkan. | **`[ASUMSI]`** | Konfigurasi aplikasi sementara menerima PDF, DOCX, XLSX, ZIP, JPG, JPEG, dan PNG hingga 25 MB. |
| 6.3 | **Kriteria Validitas Bukti** | Aturan kapan bukti wajib diunggah (apakah di setiap pembaruan, atau hanya jika progres bertambah $\ge 20\%$, atau saat mencapai $100\%$). | **`[BELUM DIKETAHUI]`** | Menentukan apakah form pembaruan progres dapat dikirim tanpa lampiran berkas. |
| 6.4 | **Tautan Luar / Tautan Cloud** | Apakah bukti dukung boleh berupa URL eksternal (misal tautan Google Drive / Cloud resmi kementerian)? | **`[BELUM DIKETAHUI]`** | Berguna jika berkas berukuran sangat besar (misal video dokumentasi lapangan). |

---

### 3.7. Alur Kerja Pembaruan Progres & Verifikasi (*Workflow*)

| No | Parameter Data | Deskripsi yang Harus Diperiksa | Klasifikasi | Catatan Teknis & Acuan Prototipe |
|---|---|---|---|---|
| 7.1 | **Formulir Isian Capaian** | Isian uraian capaian yang telah diraih dalam periode berjalan. | **`[TERKONFIRMASI]`** | Kolom "Uraian Capaian" berstatus *mandatory* (*) pada formulir update. |
| 7.2 | **Catatan Hambatan & Tindak Lanjut** | Kolom refleksi kendala lapangan dan rencana mitigasi berikutnya. | **`[TERKONFIRMASI]`** | Disediakan field textarea "Hambatan" dan "Tindak Lanjut". |
| 7.3 | **Fungsi Simpan Draf (*Draft Mode*)** | Kemampuan menyimpan progres sementara tanpa mempublikasikannya ke dashboard publik. | **`[TERKONFIRMASI]`** | Tombol "Simpan Draft" telah disediakan di antarmuka. |
| 7.4 | **Mekanisme Verifikasi Kemenko** | Apakah laporan progres K/L langsung otomatis tayang, atau membutuhkan persetujuan admin. | **`[ASUMSI]`** | Implementasi sementara memakai status Draft → Menunggu tinjauan → Disetujui/Perlu perbaikan. Hanya laporan disetujui memengaruhi progres aktif. |
| 7.5 | **Catatan Riwayat Transaksi (*Audit Trail*)** | Perekaman tanggal, waktu, identitas operator, dan perubahan laporan. | **`[TERKONFIRMASI]`** | Implementasi menyimpan audit event untuk simpan draf, submit, keputusan admin, serta unggah/hapus bukti. |

---

### 3.8. Peran Pengguna & Persyaratan Hak Akses (*Roles & Authorization*)

| No | Parameter Data | Deskripsi yang Harus Diperiksa | Klasifikasi | Catatan Teknis & Acuan Prototipe |
|---|---|---|---|---|
| 8.1 | **Peran Administrator Kemenko** | Akses monitoring nasional, peninjauan master instansi, manajemen periode, dan supervisi laporan. | **`[TERKONFIRMASI]`** | Implementasi memakai role admin dan pemeriksaan server-side. |
| 8.2 | **Peran Operator Instansi K/L** | Akses pelaporan pada Keluaran di mana instansinya tercatat sebagai Penanggung Jawab yang diverifikasi. | **`[TERKONFIRMASI]`** | Izin ditolak secara server-side untuk relasi Terkait, relasi belum ditinjau, dan Keluaran di luar kewenangan. |
| 8.3 | **Peran Pimpinan / Eksekutif (*Viewer*)** | Akun Menteri / Eselon I yang hanya dapat melihat ringkasan visual tanpa form pengisian. | **`[ASUMSI]`** | Praktik standar sistem pemerintahan untuk rapat koordinasi tingkat menteri. |
| 8.4 | **Kuantitas Akun per Instansi** | Apakah satu instansi K/L diberikan satu akun bersama (*Shared Account*) atau setiap personel operator memiliki akun personal berdasar NIP? | **`[BELUM DIKETAHUI]`** | Menentukan apakah registrasi pengguna dikelola mandiri atau oleh admin Kemenko. |

---

### 3.9. Persyaratan Integritas & Validasi Data (*Validation Rules*)

| No | Parameter Data | Deskripsi yang Harus Diperiksa | Klasifikasi | Catatan Teknis & Acuan Prototipe |
|---|---|---|---|---|
| 9.1 | **Batas Nilai Persentase** | Nilai progres wajib berupa bilangan cacah $0 \le X \le 100$. | **`[TERKONFIRMASI]`** | Slider dan numeric input diatur dengan `min="0"` dan `max="100"`. |
| 9.2 | **Integritas Nilai Realisasi** | Nilai realisasi fisik tidak boleh bernilai negatif ($X \ge 0$). | **`[TERKONFIRMASI]`** | Input field realisasi diatur dengan `min="0"`. |
| 9.3 | **Aturan Progres Menurun (*Regressive Progress*)** | Apakah sistem mengizinkan nilai progres baru lebih kecil dari progres lama (misal dari 70% turun ke 50% akibat audit ulang)? | **`[BELUM DIKETAHUI]`** | Perlu dipastikan apakah penurunan progres diperbolehkan jika disertai justifikasi khusus. |
| 9.4 | **Jendela Waktu Pelaporan (*Lock Period*)** | Apakah form terkunci otomatis setelah tanggal akhir periode. | **`[BELUM DIKETAHUI]`** | Aplikasi sementara hanya menerima laporan pada periode berstatus terbuka; admin menutupnya secara manual. Batas tanggal tidak otomatis mengunci periode. |

---

## 4. Hasil Telaah Sumber Resmi dan Batasan Implementasi

- Lampiran pada `perpres-41-2026.pdf` memuat struktur 3 Strategi, 2 Sub Strategi, 24 Program, 40 Sasaran Program, 94 Kegiatan, dan 180 Keluaran.
- Target waktu penyelesaian disimpan sebagai teks master dari kolom Perpres. Teks tersebut tidak dijadikan kalender periode pelaporan.
- Keluaran terhubung ke Kegiatan; kode Kegiatan ditafsirkan bersama konteks Strategi/Sub Strategi karena dapat berulang.
- Sembilan Keluaran mempunyai lebih dari satu Penanggung Jawab pada hasil ekstraksi. Tanggung jawab bersama tidak diratakan menjadi satu K/L.
- Ekstraksi menemukan satu kode Kegiatan yang tidak konsisten pada keluaran halaman 216; kode induknya dicocokkan ulang ke PDF dan dikoreksi. Kode hasil ekstraksi awal tetap tercatat untuk audit.
- Daftar instansi hasil parsing masih memerlukan review admin terhadap PDF. Seluruh tautan impor berstatus `pending`; tidak ada operator yang memperoleh izin tulis dari data parser saja.
- Pemberian izin melapor dipisahkan dari verifikasi nama/peran instansi. Admin secara eksplisit memberi izin hanya pada relasi Penanggung Jawab; relasi Terkait tidak dapat diberi izin dari UI.
- Tidak ada laporan progres, periode pelaporan, maupun bukti dukung simulasi yang di-seed.

### Keputusan teknis sementara yang masih perlu persetujuan

1. Formula rata-rata capaian pada dashboard/rekap menggunakan rata-rata aritmatika sederhana dari laporan disetujui; formula ini bukan substansi Perpres.
2. Workflow sementara adalah Draf → Menunggu tinjauan → Disetujui/Perlu perbaikan. Hanya laporan disetujui mengubah capaian aktif.
3. Persentase dimasukkan manual; penurunan progres tidak diblokir, tetapi perubahan tetap tercatat di riwayat.
4. Untuk Keluaran dengan beberapa Penanggung Jawab, aplikasi memakai satu laporan bersama per Keluaran per periode yang dapat diperbarui oleh relasi yang diberi izin. Model ini mencegah laporan yang saling menimpa, tetapi perlu dikonfirmasi pemilik kebijakan.
5. Periode dibuat terpisah dan dibuka/ditutup manual oleh admin. Siklus triwulanan pada mockup tidak diimpor sebagai data resmi.
6. Bukti dukung opsional; format/ukuran yang diizinkan merupakan konfigurasi teknis sementara.
7. Akun dibuat administrator; belum diputuskan tata kelola identitas, jumlah akun per K/L, persyaratan NIP, dan prosedur reset kata sandi.

## 5. Hasil Audit Database MySQL dan Pencocokan PDF (25 November 2026)

Audit dilakukan secara baca-saja pada database MySQL aplikasi; tidak ada reset, penghapusan, atau perubahan data monitoring.

- Seluruh migration tercatat telah diterapkan. Jumlah aktual: 3 Strategi, 2 Sub Strategi, 24 Program, 40 Sasaran Program, 94 Kegiatan, 180 Keluaran, 95 Instansi, dan 1.314 relasi Keluaran–Instansi.
- Perbandingan record MySQL terhadap ekstraksi sumber menemukan 0 selisih untuk Strategi, Sub Strategi, Program, Sasaran Program, Kegiatan, Keluaran, target waktu, kode induk Kegiatan, nama/peran Instansi, dan teks sumber relasi.
- Tidak ditemukan nama master kosong, target waktu kosong, Kegiatan ganda per Program/kode, relasi instansi ganda, Sub Strategi yang salah induk, atau Kegiatan yang menunjuk Sasaran Program dari Program berbeda.
- Semua 1.314 relasi Instansi masih berstatus `pending` (191 Penanggung Jawab dan 1.123 Instansi Terkait); tidak ada hak pelaporan aktif. Ini mencegah pengguna mendapat kewenangan dari hasil parsing yang belum diverifikasi.
- Database belum memiliki periode pelaporan, laporan progres, bukti dukung, atau event audit. Tabel transaksi kosong; tidak ada transaksi simulasi yang ditambahkan.

PDF berhasil diekstrak teksnya pada 261 halaman. Pencocokan frasa literal setelah normalisasi spasi menemukan 150/180 uraian Keluaran, 175/180 target waktu, dan 76/94 uraian Kegiatan. Halaman berikut **belum dapat diverifikasi secara otomatis** karena tata letak/ekstraksi tabel; ini bukan bukti bahwa substansinya salah. Perlu pemeriksaan visual PDF sebelum menyatakan setiap frasa terverifikasi:

- Keluaran: halaman 7, 27, 30, 41, 43, 50, 52, 54, 70, 78, 86, 87, 95, 97, 102, 105, 116, 121, 138, 144, 145, 160, 174, 176, 211, 217, 228, 239, 251, dan 256.
- Target waktu: halaman 41, 121, 160, 176, dan 256.
- Kegiatan: halaman 14, 16, 30, 50, 80, 86, 116, 134, 145, 155, 167, 174, 201, 211, 227, 228, 239, dan 250.

Pengecualian kode Kegiatan halaman 216 dapat diverifikasi langsung pada teks PDF: kode induk yang tercantum adalah `1.1.1`; nilai awal ekstraksi `4.1.6` tetap disimpan sebagai provenance dan catatan koreksi.

## 6. Verifikasi Visual dan Koreksi Sumber (25 November 2026)

Pencocokan nol selisih pada bagian sebelumnya hanya membuktikan bahwa MySQL mengikuti berkas JSON saat itu; pemeriksaan visual berikutnya menunjukkan beberapa kesalahan yang sama-sama terbawa ke keduanya. Oleh karena itu, hasil pencocokan internal tersebut bukan bukti bahwa seluruh ekstraksi sudah benar terhadap PDF.

Halaman 27, 41, 121, 134, 138, 160, dan 227 dibandingkan langsung dengan PDF, lalu koreksi yang terlihat jelas diterapkan pada JSON sumber dan baris MySQL yang bersangkutan:

- Halaman 27: memperbaiki urutan nama Keluaran menjadi “Tersedianya layanan angkutan barang perintis di wilayah DTPK”.
- Halaman 41: memisahkan uraian Keluaran dari target tahunan 2026–2029 (10, 20, 30, dan 40 unit).
- Halaman 121: melengkapi target menjadi “2026-2029 14 Pelabuhan”.
- Halaman 134: menghubungkan Keluaran layout Cikarang Dryport/Gedebage Dryport/Jakarta Gudang ke Kegiatan `5.1.2`, sekaligus membetulkan urutan uraian Kegiatan sesuai PDF.
- Halaman 138: menghapus duplikasi kata “internasional” pada uraian Keluaran.
- Halaman 160: memisahkan uraian sertifikasi green and smart port dari target kumulatif 10, 15, 20, dan 25 pelabuhan.
- Halaman 167: menghapus spasi ekstraksi yang memisahkan kata berhubung “public-private” dan “sekurang-kurangnya”.
- Halaman 227: memperbaiki salah ekstrak “trasformasi” menjadi “transformasi”.

Pembaruan MySQL menggunakan kunci ekstraksi/baris yang cocok dan mempertahankan ID Keluaran serta seluruh relasi instansi. Jumlah master tetap 3 Strategi, 2 Sub Strategi, 24 Program, 40 Sasaran Program, 94 Kegiatan, 180 Keluaran, 95 Instansi, dan 1.314 relasi. Tabel periode, laporan, bukti, dan audit tetap kosong.

Pemeriksaan visual halaman 14, 16, 80, 155, 167, 201, dan 250 tidak menemukan selisih isi Kegiatan/Keluaran/target selain koreksi hyphenation di halaman 167. Pemeriksaan tambahan mencakup halaman 145–146, 174–175, 211–212, 217–220, 228–229, 239, dan 251–252; baris yang berlanjut di halaman berikutnya cocok dengan rekaman master. Halaman lanjutan 31 dan 42 mengonfirmasi kelanjutan baris/daftar instansi, dan halaman 257 mengonfirmasi target 2028 (120 pelaku) dan 2029 (150 pelaku) untuk keluaran yang dimulai pada halaman 256. Kesimpulan ini terbatas pada halaman yang disebutkan; halaman mismatch lain pada daftar bagian 5 belum mendapat verifikasi menyeluruh dan tidak boleh dianggap sudah tervalidasi terhadap PDF.

Alur transaksi diuji melalui route Laravel pada koneksi MySQL di dalam transaksi luar yang di-rollback: admin memberi izin sementara pada satu Penanggung Jawab dan membuat periode; K/L berwenang menyimpan draf, mengunggah/mengunduh/menghapus bukti draf, mengirim laporan, lalu admin menyetujui; progres aktif baru berubah setelah persetujuan. Uji juga memastikan akses K/L lain ditolak, laporan kedua untuk Keluaran/periode yang sama ditolak, bukti laporan terkirim tidak dapat dihapus, serta jejak audit terbentuk. Sesi memakai driver array hanya selama proses uji agar tabel sesi aplikasi tidak berubah. Setelah rollback, jumlah baris dan status relasi kembali sama, berkas uji dihapus, dan semua tabel monitoring tetap kosong. Alur ini menemukan variabel keputusan admin yang tidak terbawa ke closure audit; bug tersebut diperbaiki dan ditambahkan tes regresi.

Berkas JSON ekstraksi sempat terpotong saat disimpan ulang dan dipulihkan dari data master MySQL yang sudah dicocokkan; struktur seeder dan seluruh 94 Kegiatan, 180 Keluaran, target, kode, teks sumber instansi, serta 1.314 relasi dipertahankan. Susunan potongan token mentah pada `cells.instansi` tidak tersedia lagi sebagai array asli; teks sumber lengkap tetap disimpan pada `institution_source_text`, dan bagian relasi instansi tersimpan terpisah. Karena JSON dipulihkan dari MySQL, kecocokan keduanya adalah pemeriksaan konsistensi, bukan validasi independen terhadap PDF. PDF tetap menjadi acuan resmi; uji seeder SQLite lulus. Transaksi uji sudah di-rollback, tetapi nilai `AUTO_INCREMENT` MySQL dapat memiliki celah meski tidak ada baris uji yang tertinggal.
