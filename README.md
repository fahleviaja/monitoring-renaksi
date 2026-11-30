# Sistem Monitoring Rencana Aksi Perpres 41 Tahun 2026

Aplikasi Laravel untuk memantau Rencana Aksi Penguatan Logistik Nasional. Tampilan, dashboard, Monev, detail Keluaran, manajemen akun, bukti dukung, dan riwayat tetap menggunakan UI aplikasi yang ada.

## Database dan deployment

Quick start lokal memakai SQLite; deployment menggunakan MySQL 8+ atau MariaDB yang kompatibel. Atur `DB_CONNECTION`, `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, dan `DB_PASSWORD` di environment server. Jangan menaruh kredensial database di repositori.

Untuk database existing, jalankan migration tambahan dengan backup dan prosedur deployment biasa:

```powershell
php artisan migrate --force
```

Jangan gunakan `migrate:fresh`. Migration tambahan mempertahankan laporan, bukti, dan relasi yang ada. Migration terbaru menstandarkan email operator tanpa mengubah hash password atau status akun, serta menambah ruang diskusi per Keluaran. Migration multi-PJ sebelumnya menambahkan identitas PJ per stream kontribusi dan satu progres resmi per Keluaran-periode. Laporan lama yang telah disetujui dibawa sebagai progres resmi; laporan lama yang PJ-nya tidak dapat dipastikan tetap tidak teratribusi. Koreksi relasi menghapus **Instansi Terkait** Kementerian Perhubungan hanya pada Keluaran **Rancangan SKKNI bidang Logistik** (halaman 232); relasi Kemenhub sebagai **Penanggung Jawab** tetap ada.

## Akun dan kewenangan

- Jalankan `php artisan renaksi:sync-operator-accounts` setelah data master tersedia. Perintah ini idempoten dan menyiapkan satu akun aktif untuk setiap K/L dengan relasi Penanggung Jawab; Kemenko Perekonomian termasuk operator sesuai relasi Perpres. Akun baru tidak menampilkan password.
- ID login operator mengikuti pola `operator@<domain-instansi>`, sedangkan akun admin tetap terpisah sebagai `admin@kemenko.go.id`.
- Password yang sudah diterbitkan tidak diubah saat email operator dinormalisasi. Login pertama menampilkan pengingat untuk mengganti password, tetapi penggantian tidak wajib dan dapat ditutup.
- Admin dapat menetapkan kata sandi sementara manual untuk akun lain pada halaman Pengguna. Masukkan password baru dan konfirmasi (minimal 12 karakter), lalu sampaikan melalui jalur resmi. Sistem menyimpan hash saja, membatalkan token reset lama, mencatat aktivitas tanpa password, dan menandai akun agar pengguna disarankan mengganti password sesudah login. Reset admin yang sedang login dilakukan melalui menu Ubah kata sandi.
- Fitur lupa password mandiri tetap menggunakan token Laravel yang disimpan dalam bentuk hash dan berlaku 60 menit secara default (`AUTH_PASSWORD_RESET_EXPIRE`); pembatasan penerbitan token default 60 detik (`AUTH_PASSWORD_RESET_THROTTLE`). Fitur mandiri ini memerlukan SMTP; pengaturan password sementara oleh Admin tidak.
- Konfigurasi reset email di `.env`: `MAIL_MAILER=smtp`, `MAIL_HOST`, `MAIL_PORT`, `MAIL_FROM_ADDRESS`, `MAIL_USERNAME`, dan `MAIL_PASSWORD` sesuai relay resmi instansi. Gunakan koneksi terenkripsi bila diwajibkan relay. Nilai contoh lokal `log`/`127.0.0.1` sengaja tidak dianggap sebagai SMTP siap-kirim; formulir akan memberi tahu bila email belum bisa dikirim. Jangan simpan kredensial SMTP di repository.
- Untuk mereset akun admin yang sudah ada tanpa membuat akun baru, jalankan `php artisan renaksi:reset-admin-password` di terminal interaktif. Secara default perintah mencari `admin@kemenko.go.id`; akun lain dapat ditentukan sebagai argumen email. Masukkan password baru (minimal 12 karakter) dua kali pada prompt tersembunyi. Password tidak dicatat dalam audit event.
- Admin Kemenko dapat melihat seluruh Keluaran, kontribusi, bukti dukung, dan aktivitas; meninjau/meminta revisi kontribusi serta menetapkan progres resmi. Operator PJ dan Instansi Terkait dapat melihat laporan pada Keluaran yang melibatkan instansinya, memberi review internal dan catatan, serta mengunggah dokumen pendukung melalui formulir review/diskusi. Review internal tidak mengubah status laporan atau menggantikan pemeriksaan Admin. Hanya PJ yang dapat menyusun/memperbarui kontribusinya dan menetapkan laporan final untuk diajukan ke Admin; setiap PJ tetap memiliki stream kontribusi terpisah. Instansi Terkait tidak dapat mengajukan laporan PJ, menyetujui laporan resmi, atau menetapkan progres final.
- Tidak ada proses verifikasi/otorisasi admin terhadap relasi PJ. Admin Kemenko mengelola akun dan memeriksa laporan.

## Pelaporan

Administrator membuat periode bulanan, membuka/menutup periode, lalu menetapkan deadline laporan awal, jumlah revisi maksimum, dan deadline revisi secara terpisah untuk setiap Keluaran. Jadwal ini tidak mengubah target penyelesaian yang tercantum di Perpres.

Operator PJ mengirim persentase progres aktual, status pelaksanaan (**Terlaksana**, **Belum Terlaksana**, **Tidak Terlaksana**, atau **Dalam Proses**), uraian perkembangan, dan bukti dukung. Setiap pengiriman—termasuk revisi—wajib memiliki bukti baru. Admin memberi keputusan **Disetujui** atau **Perlu Revisi** untuk tiap kontribusi. Setelah tidak ada kontribusi yang menunggu pemeriksaan dan sedikitnya satu kontribusi disetujui, admin menetapkan satu nilai serta status pelaksanaan resmi Keluaran secara eksplisit dengan catatan keputusan wajib; pemilihan kontribusi rujukan bersifat opsional. Nilai antar-PJ tidak dijumlahkan atau dirata-ratakan. Hanya penetapan resmi admin yang masuk ke dashboard, Monev, detail, dan rekap. Snapshot, identitas akun/KL, bukti, keputusan kontribusi, diskusi, dan perubahan keputusan progres resmi tersimpan sebagai riwayat.

Rekap mendukung tampilan bulanan dan filter triwulanan yang menampilkan tiga bulan secara berdampingan tanpa menghitung rata-rata progres.

## Data master Perpres

`php artisan db:seed --class=PerpresMasterSeeder` mengimpor hierarki dan relasi instansi dari `database/seeders/data/perpres-41-2026-extraction.json`. Seeder mempertahankan provenance halaman sumber dan tidak membuat laporan atau bukti dukung simulasi.

## Pengujian

```powershell
php artisan test
```

PHPUnit dipaksa menggunakan SQLite in-memory, sehingga test tidak menulis ke database MySQL yang dikonfigurasi untuk aplikasi.
