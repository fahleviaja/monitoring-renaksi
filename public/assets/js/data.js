/* ================================================================
   MOCK DATA — DATA SIMULASI
   Sistem Monitoring Rencana Aksi Perpres 41 Tahun 2026
   CATATAN: DATA SIMULASI — Bukan data resmi Rencana Aksi Perpres 41 Tahun 2026
   ================================================================ */

const APP_NAME = 'SiMonev Perpres 41/2026';
const APP_SUBTITLE = 'Sistem Monitoring Rencana Aksi Perpres 41 Tahun 2026';
const DATA_DISCLAIMER = 'DATA SIMULASI — Bukan data resmi Rencana Aksi Perpres 41 Tahun 2026.';

/* ----------------------------------------------------------------
   Users / Roles
   ---------------------------------------------------------------- */
const USERS = [
  {
    id: 'admin-kemenko',
    username: 'admin.kemenko',
    password: 'admin123',
    name: 'Dr. Hendra Santoso',
    role: 'Admin Kemenko',
    roleCode: 'admin',
    kl: null,
    avatar: 'HS',
    email: 'admin@kemenko.go.id',
    unit: 'Kemenko Bidang Perekonomian',
  },
  {
    id: 'op-kemenhub',
    username: 'op.kemenhub',
    password: 'pass123',
    name: 'Budi Raharjo, S.T.',
    role: 'Operator Kemenhub',
    roleCode: 'operator',
    kl: 'Kementerian Perhubungan',
    klCode: 'kemenhub',
    avatar: 'BR',
    email: 'budi.r@kemenhub.go.id',
    unit: 'Biro Perencanaan Kemenhub',
  },
  {
    id: 'op-kemenkeu',
    username: 'op.kemenkeu',
    password: 'pass123',
    name: 'Siti Rahayu, S.E., M.M.',
    role: 'Operator Kemenkeu',
    roleCode: 'operator',
    kl: 'Kementerian Keuangan',
    klCode: 'kemenkeu',
    avatar: 'SR',
    email: 'siti.r@kemenkeu.go.id',
    unit: 'Biro Perencanaan Kemenkeu',
  },
  {
    id: 'op-kemenperin',
    username: 'op.kemenperin',
    password: 'pass123',
    name: 'Ahmad Fauzi, S.T., M.T.',
    role: 'Operator Kemenperin',
    roleCode: 'operator',
    kl: 'Kementerian Perindustrian',
    klCode: 'kemenperin',
    avatar: 'AF',
    email: 'ahmad.f@kemenperin.go.id',
    unit: 'Biro Perencanaan Kemenperin',
  },
];

/* ----------------------------------------------------------------
   Institutions (K/L)
   ---------------------------------------------------------------- */
const KL_LIST = [
  { code: 'kemenhub',   name: 'Kementerian Perhubungan',   short: 'Kemenhub' },
  { code: 'kemenkeu',   name: 'Kementerian Keuangan',       short: 'Kemenkeu' },
  { code: 'kemenperin', name: 'Kementerian Perindustrian',  short: 'Kemenperin' },
  { code: 'kemendag',   name: 'Kementerian Perdagangan',    short: 'Kemendag' },
];

/* ----------------------------------------------------------------
   Status Definitions
   ---------------------------------------------------------------- */
const STATUS = {
  selesai:   { label: 'Selesai',         badge: 'badge-success', color: '#16A34A', min: 100, max: 100 },
  proses:    { label: 'Dalam Proses',    badge: 'badge-info',    color: '#3184DB', min: 1,   max: 99  },
  belum:     { label: 'Belum Dilaporkan', badge: 'badge-neutral', color: '#64748B', min: 0,   max: 0   },
  terlambat: { label: 'Terlambat',       badge: 'badge-danger',  color: '#DC2626', min: 0,   max: 30  },
};

function getStatus(progress) {
  if (progress === 100) return 'selesai';
  if (progress === 0)   return 'belum';
  return 'proses';
}

/* ----------------------------------------------------------------
   Storage Helpers (Prototype Session Persistence)
   ---------------------------------------------------------------- */
function loadFromStorage(key, defaultData) {
  try {
    const saved = typeof sessionStorage !== 'undefined' ? sessionStorage.getItem(key) : null;
    if (saved) {
      return JSON.parse(saved);
    }
  } catch (e) {
    console.warn('Failed to load from sessionStorage:', key, e);
  }
  return JSON.parse(JSON.stringify(defaultData));
}

function saveToStorage(key, data) {
  try {
    if (typeof sessionStorage !== 'undefined') {
      sessionStorage.setItem(key, JSON.stringify(data));
    }
  } catch (e) {
    console.warn('Failed to save to sessionStorage:', key, e);
  }
}

/* ----------------------------------------------------------------
   Hierarchical Data: Strategi → Program → Output
   ---------------------------------------------------------------- */
const INITIAL_STRATEGI_DATA = [
  {
    id: 's1',
    no: '1',
    nama: 'Strategi 1 — Penguatan Konektivitas dan Infrastruktur Nasional (Simulasi)',
    deskripsi: 'Meningkatkan kualitas dan kuantitas infrastruktur transportasi, logistik, dan konektivitas antarwilayah dalam rangka mendukung pemerataan ekonomi nasional.',
    programs: [
      {
        id: 'p1-1',
        strategi_id: 's1',
        no: '1.1',
        nama: 'Program 1.1 — Peningkatan Kapasitas Jaringan Transportasi Laut dan Udara (Simulasi)',
        deskripsi: 'Program peningkatan kapasitas pelabuhan, bandara, dan jalur pelayaran nasional.',
        outputs: [
          {
            id: 'o1-1-1',
            program_id: 'p1-1',
            strategi_id: 's1',
            no: '1.1.1',
            nama: 'Output 1.1.1 — Pembangunan Terminal Peti Kemas Tahap II (Simulasi)',
            kl: 'kemenhub',
            klName: 'Kementerian Perhubungan',
            target: 'Terselesaikannya 2 terminal peti kemas baru berkapasitas 500.000 TEUs/tahun',
            satuan: 'Terminal',
            volume: 2,
            realisasi: 1,
            progress: 65,
            lastUpdate: '2026-11-10',
            lastUpdateUser: 'Budi Raharjo, S.T.',
            hasBuktiDukung: true,
            deskripsi: 'Pembangunan terminal peti kemas tahap kedua di pelabuhan strategis untuk mendukung kapasitas ekspor nasional.',
            periodeTarget: 'Q4 2026',
          },
          {
            id: 'o1-1-2',
            program_id: 'p1-1',
            strategi_id: 's1',
            no: '1.1.2',
            nama: 'Output 1.1.2 — Peningkatan Kapasitas Bandara Internasional (Simulasi)',
            kl: 'kemenhub',
            klName: 'Kementerian Perhubungan',
            target: 'Tersedianya fasilitas terminal baru berkapasitas 10 juta penumpang/tahun',
            satuan: 'Paket',
            volume: 1,
            realisasi: 0,
            progress: 35,
            lastUpdate: '2026-10-28',
            lastUpdateUser: 'Budi Raharjo, S.T.',
            hasBuktiDukung: true,
            deskripsi: 'Perluasan dan modernisasi terminal penumpang bandara internasional.',
            periodeTarget: 'Q2 2027',
          },
          {
            id: 'o1-1-3',
            program_id: 'p1-1',
            strategi_id: 's1',
            no: '1.1.3',
            nama: 'Output 1.1.3 — Penyusunan Regulasi Konektivitas Maritim (Simulasi)',
            kl: 'kemenhub',
            klName: 'Kementerian Perhubungan',
            target: '1 Paket Regulasi Konektivitas Maritim',
            satuan: 'Regulasi',
            volume: 1,
            realisasi: 1,
            progress: 100,
            lastUpdate: '2026-09-15',
            lastUpdateUser: 'Budi Raharjo, S.T.',
            hasBuktiDukung: true,
            deskripsi: 'Penyusunan paket regulasi untuk mendukung program tol laut nasional.',
            periodeTarget: 'Q3 2026',
          },
        ],
      },
      {
        id: 'p1-2',
        strategi_id: 's1',
        no: '1.2',
        nama: 'Program 1.2 — Pengembangan Infrastruktur Logistik Terintegrasi (Simulasi)',
        deskripsi: 'Pembangunan pusat logistik terpadu dan digitalisasi rantai pasok nasional.',
        outputs: [
          {
            id: 'o1-2-1',
            program_id: 'p1-2',
            strategi_id: 's1',
            no: '1.2.1',
            nama: 'Output 1.2.1 — Pembangunan Pusat Logistik Berikat Regional (Simulasi)',
            kl: 'kemenkeu',
            klName: 'Kementerian Keuangan',
            target: '3 Pusat Logistik Berikat di wilayah timur Indonesia',
            satuan: 'PLB',
            volume: 3,
            realisasi: 1,
            progress: 50,
            lastUpdate: '2026-11-05',
            lastUpdateUser: 'Siti Rahayu, S.E., M.M.',
            hasBuktiDukung: false,
            deskripsi: 'Pembangunan PLB untuk mendorong efisiensi logistik impor bahan baku industri.',
            periodeTarget: 'Q4 2027',
          },
          {
            id: 'o1-2-2',
            program_id: 'p1-2',
            strategi_id: 's1',
            no: '1.2.2',
            nama: 'Output 1.2.2 — Digitalisasi Sistem Kepabeanan (Simulasi)',
            kl: 'kemenkeu',
            klName: 'Kementerian Keuangan',
            target: 'Implementasi sistem CEISA 4.0 di 10 Kantor Wilayah',
            satuan: 'Kanwil',
            volume: 10,
            realisasi: 7,
            progress: 80,
            lastUpdate: '2026-11-12',
            lastUpdateUser: 'Siti Rahayu, S.E., M.M.',
            hasBuktiDukung: true,
            deskripsi: 'Modernisasi sistem informasi kepabeanan untuk mendukung kemudahan berusaha.',
            periodeTarget: 'Q1 2027',
          },
        ],
      },
    ],
  },
  {
    id: 's2',
    no: '2',
    nama: 'Strategi 2 — Penguatan Daya Saing Industri dan Hilirisasi (Simulasi)',
    deskripsi: 'Meningkatkan nilai tambah produk industri dalam negeri melalui program hilirisasi komoditas strategis dan penguatan daya saing sektor manufaktur.',
    programs: [
      {
        id: 'p2-1',
        strategi_id: 's2',
        no: '2.1',
        nama: 'Program 2.1 — Hilirisasi Komoditas Mineral dan Pertanian (Simulasi)',
        deskripsi: 'Percepatan hilirisasi nikel, bauksit, tembaga, dan produk pertanian unggulan.',
        outputs: [
          {
            id: 'o2-1-1',
            program_id: 'p2-1',
            strategi_id: 's2',
            no: '2.1.1',
            nama: 'Output 2.1.1 — Fasilitas Fiskal untuk Industri Smelter (Simulasi)',
            kl: 'kemenkeu',
            klName: 'Kementerian Keuangan',
            target: 'Tersedianya kebijakan fiskal insentif untuk 5 proyek smelter nasional',
            satuan: 'Paket Kebijakan',
            volume: 5,
            realisasi: 5,
            progress: 100,
            lastUpdate: '2026-08-20',
            lastUpdateUser: 'Siti Rahayu, S.E., M.M.',
            hasBuktiDukung: true,
            deskripsi: 'Paket insentif fiskal untuk mendukung pembangunan smelter dalam negeri.',
            periodeTarget: 'Q2 2026',
          },
          {
            id: 'o2-1-2',
            program_id: 'p2-1',
            strategi_id: 's2',
            no: '2.1.2',
            nama: 'Output 2.1.2 — Pembangunan Kawasan Industri Hilirisasi (Simulasi)',
            kl: 'kemenperin',
            klName: 'Kementerian Perindustrian',
            target: '2 Kawasan Industri Hilirisasi beroperasi penuh',
            satuan: 'Kawasan',
            volume: 2,
            realisasi: 0,
            progress: 20,
            lastUpdate: '2026-10-15',
            lastUpdateUser: 'Ahmad Fauzi, S.T., M.T.',
            hasBuktiDukung: false,
            deskripsi: 'Pembangunan kawasan industri terpadu untuk pengolahan mineral dalam negeri.',
            periodeTarget: 'Q4 2027',
          },
        ],
      },
      {
        id: 'p2-2',
        strategi_id: 's2',
        no: '2.2',
        nama: 'Program 2.2 — Penguatan Rantai Nilai Industri Manufaktur (Simulasi)',
        deskripsi: 'Penguatan ekosistem industri manufaktur nasional untuk meningkatkan ekspor produk bernilai tambah tinggi.',
        outputs: [
          {
            id: 'o2-2-1',
            program_id: 'p2-2',
            strategi_id: 's2',
            no: '2.2.1',
            nama: 'Output 2.2.1 — Peta Jalan Industri Tekstil dan Produk Tekstil (Simulasi)',
            kl: 'kemenperin',
            klName: 'Kementerian Perindustrian',
            target: '1 Dokumen Peta Jalan Industri TPT 2026-2030',
            satuan: 'Dokumen',
            volume: 1,
            realisasi: 1,
            progress: 80,
            lastUpdate: '2026-11-01',
            lastUpdateUser: 'Ahmad Fauzi, S.T., M.T.',
            hasBuktiDukung: true,
            deskripsi: 'Penyusunan roadmap industri tekstil untuk merespons dinamika perdagangan global.',
            periodeTarget: 'Q4 2026',
          },
          {
            id: 'o2-2-2',
            program_id: 'p2-2',
            strategi_id: 's2',
            no: '2.2.2',
            nama: 'Output 2.2.2 — Program Fasilitasi Ekspor Produk Manufaktur (Simulasi)',
            kl: 'kemendag',
            klName: 'Kementerian Perdagangan',
            target: 'Fasilitasi ekspor 50 perusahaan manufaktur skala menengah',
            satuan: 'Perusahaan',
            volume: 50,
            realisasi: 32,
            progress: 65,
            lastUpdate: '2026-11-08',
            lastUpdateUser: 'Op. Kemendag',
            hasBuktiDukung: false,
            deskripsi: 'Program pendampingan dan fasilitasi akses pasar ekspor bagi perusahaan manufaktur.',
            periodeTarget: 'Q4 2026',
          },
        ],
      },
    ],
  },
  {
    id: 's3',
    no: '3',
    nama: 'Strategi 3 — Reformasi Kebijakan Fiskal dan Kemudahan Berusaha (Simulasi)',
    deskripsi: 'Memperkuat iklim investasi melalui reformasi kebijakan fiskal, simplifikasi regulasi, dan percepatan layanan perizinan berusaha.',
    programs: [
      {
        id: 'p3-1',
        strategi_id: 's3',
        no: '3.1',
        nama: 'Program 3.1 — Reformasi Layanan Perizinan Terintegrasi (Simulasi)',
        deskripsi: 'Implementasi OSS berbasis risiko dan percepatan penerbitan izin usaha strategis.',
        outputs: [
          {
            id: 'o3-1-1',
            program_id: 'p3-1',
            strategi_id: 's3',
            no: '3.1.1',
            nama: 'Output 3.1.1 — Implementasi OSS Berbasis Risiko Lanjutan (Simulasi)',
            kl: 'kemenkeu',
            klName: 'Kementerian Keuangan',
            target: 'OSS RBA terimplementasi penuh di 34 provinsi',
            satuan: 'Provinsi',
            volume: 34,
            realisasi: 34,
            progress: 100,
            lastUpdate: '2026-07-30',
            lastUpdateUser: 'Siti Rahayu, S.E., M.M.',
            hasBuktiDukung: true,
            deskripsi: 'Perluasan sistem OSS Berbasis Risiko ke seluruh wilayah Indonesia.',
            periodeTarget: 'Q2 2026',
          },
          {
            id: 'o3-1-2',
            program_id: 'p3-1',
            strategi_id: 's3',
            no: '3.1.2',
            nama: 'Output 3.1.2 — Penyederhanaan Regulasi Sektor Investasi (Simulasi)',
            kl: 'kemenkeu',
            klName: 'Kementerian Keuangan',
            target: '30 regulasi investasi yang disederhanakan',
            satuan: 'Regulasi',
            volume: 30,
            realisasi: 12,
            progress: 0,
            lastUpdate: null,
            lastUpdateUser: null,
            hasBuktiDukung: false,
            deskripsi: 'Program deregulasi untuk menghapus tumpang tindih regulasi di sektor investasi.',
            periodeTarget: 'Q2 2027',
          },
        ],
      },
    ],
  },
];

let STRATEGI_DATA = loadFromStorage('simonev_strategi', INITIAL_STRATEGI_DATA);
function saveStrategiData() { saveToStorage('simonev_strategi', STRATEGI_DATA); }

/* ----------------------------------------------------------------
   History / Riwayat Update (per output ID)
   ---------------------------------------------------------------- */
const INITIAL_RIWAYAT_DATA = {
  'o1-1-1': [
    {
      id: 'r1', tanggal: '2026-11-10', user: 'Budi Raharjo, S.T.',
      progresSebelum: 50, progressTerbaru: 65,
      keterangan: 'Telah selesai fondasi dan struktur utama terminal. Pekerjaan atap dan fasilitas penunjang sedang berlangsung.',
      dokumen: 'Laporan_Progres_Nov2026.pdf',
    },
    {
      id: 'r2', tanggal: '2026-10-01', user: 'Budi Raharjo, S.T.',
      progresSebelum: 35, progressTerbaru: 50,
      keterangan: 'Pekerjaan pondasi selesai 100%. Pemasangan rangka baja telah dimulai.',
      dokumen: 'Laporan_Progres_Okt2026.pdf',
    },
    {
      id: 'r3', tanggal: '2026-09-05', user: 'Budi Raharjo, S.T.',
      progresSebelum: 20, progressTerbaru: 35,
      keterangan: 'Pekerjaan persiapan lahan dan galian fondasi selesai.',
      dokumen: null,
    },
  ],
  'o1-1-2': [
    {
      id: 'r4', tanggal: '2026-10-28', user: 'Budi Raharjo, S.T.',
      progresSebelum: 20, progressTerbaru: 35,
      keterangan: 'DED (Detail Engineering Design) telah selesai. Proses lelang konstruksi sedang berjalan.',
      dokumen: 'DED_Bandara_v2.pdf',
    },
    {
      id: 'r5', tanggal: '2026-09-10', user: 'Budi Raharjo, S.T.',
      progresSebelum: 0, progressTerbaru: 20,
      keterangan: 'Studi kelayakan telah selesai dan disetujui Kementerian.',
      dokumen: 'Feasibility_Study.pdf',
    },
  ],
  'o1-2-2': [
    {
      id: 'r6', tanggal: '2026-11-12', user: 'Siti Rahayu, S.E., M.M.',
      progresSebelum: 65, progressTerbaru: 80,
      keterangan: 'Implementasi CEISA 4.0 berhasil di 7 Kanwil. Sisa 3 Kanwil dalam proses migrasi data.',
      dokumen: 'Laporan_CEISA_Nov2026.pdf',
    },
  ],
};

let RIWAYAT_DATA = loadFromStorage('simonev_riwayat', INITIAL_RIWAYAT_DATA);
function saveRiwayatData() { saveToStorage('simonev_riwayat', RIWAYAT_DATA); }

/* ----------------------------------------------------------------
   Mock Evidence Files (per output ID)
   ---------------------------------------------------------------- */
const INITIAL_BUKTI_DATA = {
  'o1-1-1': [
    { id: 'f1', nama: 'SK_Pembangunan_Terminal.pdf', tipe: 'PDF', ukuran: '2.3 MB', tanggal: '2026-09-10', uploader: 'Budi Raharjo' },
    { id: 'f2', nama: 'Foto_Progres_Okt2026.zip', tipe: 'ZIP', ukuran: '15.7 MB', tanggal: '2026-10-20', uploader: 'Budi Raharjo' },
    { id: 'f3', nama: 'Laporan_Bulanan_Okt2026.pdf', tipe: 'PDF', ukuran: '1.1 MB', tanggal: '2026-10-31', uploader: 'Budi Raharjo' },
  ],
  'o1-1-3': [
    { id: 'f4', nama: 'Perpres_Konektivitas_Maritim.pdf', tipe: 'PDF', ukuran: '890 KB', tanggal: '2026-09-15', uploader: 'Budi Raharjo' },
    { id: 'f5', nama: 'Naskah_Akademik.pdf', tipe: 'PDF', ukuran: '3.2 MB', tanggal: '2026-07-01', uploader: 'Budi Raharjo' },
  ],
  'o1-2-2': [
    { id: 'f6', nama: 'Berita_Acara_Go_Live_CEISA.pdf', tipe: 'PDF', ukuran: '500 KB', tanggal: '2026-11-12', uploader: 'Siti Rahayu' },
  ],
  'o2-1-1': [
    { id: 'f7', nama: 'PMK_Insentif_Smelter.pdf', tipe: 'PDF', ukuran: '1.5 MB', tanggal: '2026-08-20', uploader: 'Siti Rahayu' },
  ],
  'o2-2-1': [
    { id: 'f8', nama: 'Draft_Roadmap_TPT_v3.pdf', tipe: 'PDF', ukuran: '4.8 MB', tanggal: '2026-11-01', uploader: 'Ahmad Fauzi' },
  ],
  'o3-1-1': [
    { id: 'f9', nama: 'Laporan_OSS_34_Provinsi.pdf', tipe: 'PDF', ukuran: '2.1 MB', tanggal: '2026-07-30', uploader: 'Siti Rahayu' },
    { id: 'f10', nama: 'Rekapitulasi_Izin_Terbit.xlsx', tipe: 'XLSX', ukuran: '340 KB', tanggal: '2026-07-30', uploader: 'Siti Rahayu' },
  ],
};

let BUKTI_DUKUNG_DATA = loadFromStorage('simonev_bukti', INITIAL_BUKTI_DATA);
function saveBuktiData() { saveToStorage('simonev_bukti', BUKTI_DUKUNG_DATA); }

/* ----------------------------------------------------------------
   Informasi / Announcements
   ---------------------------------------------------------------- */
const INFORMASI_DATA = [
  {
    id: 'info-1',
    judul: 'Pembukaan Periode Pelaporan Rencana Aksi Triwulan IV Tahun 2026',
    kategori: 'Pengumuman',
    tanggal: '2026-11-15',
    featured: true,
    ringkasan: 'Kepada seluruh Operator Kementerian/Lembaga, periode pelaporan progres Rencana Aksi Perpres 41 Tahun 2026 untuk Triwulan IV (Oktober–Desember 2026) telah resmi dibuka. Batas akhir pelaporan adalah 31 Desember 2026.',
    isi: 'Kepada seluruh Operator Kementerian/Lembaga yang terdaftar dalam sistem,\n\nBersama ini diberitahukan bahwa periode pelaporan progres pelaksanaan Rencana Aksi Perpres 41 Tahun 2026 untuk Triwulan IV (Oktober–Desember 2026) telah resmi dibuka per tanggal 1 November 2026.\n\nBatas akhir pengisian progres dan upload bukti dukung adalah 31 Desember 2026 pukul 23.59 WIB.\n\nSeluruh Operator K/L dimohon untuk segera memperbarui data progres sesuai capaian aktual dan melampirkan bukti dukung yang relevan.\n\nUntuk informasi lebih lanjut, hubungi Sekretariat Kemenko Bidang Perekonomian.',
  },
  {
    id: 'info-2',
    judul: 'Panduan Teknis Pengisian Progres dan Upload Bukti Dukung',
    kategori: 'Pedoman',
    tanggal: '2026-11-10',
    featured: false,
    ringkasan: 'Panduan teknis resmi penggunaan Sistem Monitoring Rencana Aksi untuk Operator K/L telah tersedia. Panduan mencakup tata cara pengisian progress, upload dokumen, dan format pelaporan.',
    isi: 'Panduan Teknis Penggunaan Sistem Monitoring Rencana Aksi Perpres 41 Tahun 2026 telah tersedia dan dapat diakses melalui tautan berikut.\n\nPanduan mencakup:\n1. Cara login ke sistem\n2. Navigasi halaman Monitoring & Evaluasi\n3. Tata cara pengisian persentase progres\n4. Format uraian capaian yang baik dan benar\n5. Jenis dokumen bukti dukung yang dapat diterima\n6. Cara upload dan verifikasi dokumen\n7. Melihat riwayat update\n\nSilakan unduh panduan dan sebarkan kepada seluruh staf yang terlibat dalam pelaporan.',
  },
  {
    id: 'info-3',
    judul: 'Jadwal Rapat Koordinasi Monitoring Rencana Aksi Perpres 41/2026',
    kategori: 'Pengumuman',
    tanggal: '2026-11-08',
    featured: false,
    ringkasan: 'Rapat Koordinasi Monitoring Rencana Aksi Perpres 41 Tahun 2026 dijadwalkan pada 20 November 2026, pukul 09.00–12.00 WIB, di Kantor Kemenko Bidang Perekonomian.',
    isi: 'Kepada Yth.\nSeluruh Penanggung Jawab Program dan Operator K/L\n\nUndangan Rapat Koordinasi Monitoring Rencana Aksi Perpres 41 Tahun 2026:\nHari/Tanggal : Kamis, 20 November 2026\nWaktu        : Pukul 09.00–12.00 WIB\nTempat       : Ruang Rapat Nusantara III, Kemenko Bidang Perekonomian\nAgenda       : (1) Evaluasi capaian Triwulan III; (2) Identifikasi hambatan; (3) Rencana percepatan Q4.\n\nKonfirmasi kehadiran paling lambat 18 November 2026.',
  },
  {
    id: 'info-4',
    judul: 'Laporan Rekapitulasi Capaian Rencana Aksi Triwulan III 2026',
    kategori: 'Laporan',
    tanggal: '2026-11-01',
    featured: false,
    ringkasan: 'Laporan rekapitulasi capaian Rencana Aksi Perpres 41 Tahun 2026 untuk Triwulan III (Juli–September 2026) telah diterbitkan. Rata-rata capaian progres secara keseluruhan mencapai 61,8%.',
    isi: 'Laporan Rekapitulasi Capaian Rencana Aksi Triwulan III Tahun 2026 telah diterbitkan oleh Kemenko Bidang Perekonomian.\n\nRingkasan Capaian:\n- Strategi 1: 57,5%\n- Strategi 2: 66,25%\n- Strategi 3: Sebagian sudah selesai\n- Rata-rata keseluruhan: 61,8%\n\nOutput yang telah selesai: 3 dari 11 output\nOutput dalam proses: 7 dari 11 output\nOutput belum dilaporkan: 1 dari 11 output',
  },
  {
    id: 'info-5',
    judul: 'Perpres Nomor 41 Tahun 2026 tentang Rencana Aksi Percepatan Pembangunan Ekonomi',
    kategori: 'Regulasi',
    tanggal: '2026-01-15',
    featured: false,
    ringkasan: 'Peraturan Presiden Nomor 41 Tahun 2026 yang menjadi landasan hukum pelaksanaan Rencana Aksi Percepatan Pembangunan Ekonomi Nasional telah ditetapkan dan mulai berlaku.',
    isi: 'Peraturan Presiden Nomor 41 Tahun 2026 tentang Rencana Aksi Percepatan Pembangunan Ekonomi Nasional telah ditetapkan oleh Presiden Republik Indonesia.\n\nPerpres ini menetapkan:\n- Strategi percepatan pembangunan ekonomi nasional\n- Rencana aksi dengan hierarki Strategi → Program → Output\n- Pembagian tanggung jawab K/L\n- Mekanisme monitoring dan evaluasi\n- Periode pelaksanaan 2026–2028\n\nSalinan Perpres dapat diunduh pada tautan terlampir.',
  },
  {
    id: 'info-6',
    judul: 'Penunjukan Operator Sistem Monitoring Rencana Aksi K/L',
    kategori: 'Pengumuman',
    tanggal: '2026-02-10',
    featured: false,
    ringkasan: 'Seluruh Kementerian/Lembaga yang tercantum dalam Perpres 41 Tahun 2026 dimohon untuk segera menunjuk Operator resmi Sistem Monitoring Rencana Aksi dan mendaftarkan akun ke Kemenko Perekonomian.',
    isi: 'Kepada Yth.\nSekretaris Jenderal / Sekretaris Utama Kementerian/Lembaga terkait\n\nDalam rangka implementasi Sistem Monitoring Rencana Aksi Perpres 41 Tahun 2026, dimohon kepada seluruh K/L untuk:\n1. Menunjuk minimal 1 (satu) Operator resmi\n2. Mengisi formulir penunjukan operator\n3. Menyerahkan formulir ke Kemenko Perekonomian paling lambat 28 Februari 2026\n\nOperator akan mendapatkan akun akses sistem dan pelatihan teknis penggunaan aplikasi.',
  },
];

/* ----------------------------------------------------------------
   Timeline Monitoring
   ---------------------------------------------------------------- */
const TIMELINE_DATA = [
  { periode: 'Q1 2026 (Jan–Mar)', status: 'selesai', label: 'Penetapan Rencana Aksi & Distribusi Akun', tanggal: '31 Mar 2026' },
  { periode: 'Q2 2026 (Apr–Jun)', status: 'selesai', label: 'Pelaporan Progres Triwulan I & Rapat Koordinasi I', tanggal: '30 Jun 2026' },
  { periode: 'Q3 2026 (Jul–Sep)', status: 'selesai', label: 'Pelaporan Progres Triwulan II & Evaluasi Tengah Tahun', tanggal: '30 Sep 2026' },
  { periode: 'Q4 2026 (Okt–Des)', status: 'aktif',   label: 'Pelaporan Progres Triwulan III & Evaluasi Akhir Tahun', tanggal: '31 Des 2026' },
  { periode: 'Q1 2027 (Jan–Mar)', status: 'akan',    label: 'Pelaporan Progres Triwulan IV & Rapat Koordinasi II', tanggal: '31 Mar 2027' },
];

/* ----------------------------------------------------------------
   Notifications
   ---------------------------------------------------------------- */
const NOTIFIKASI_DATA = [
  { id: 'n1', judul: 'Reminder: Batas pelaporan Q4 2026', waktu: '2 jam lalu', baca: false, type: 'warning' },
  { id: 'n2', judul: 'Output 1.1.1 berhasil diperbarui', waktu: '1 hari lalu', baca: false, type: 'success' },
  { id: 'n3', judul: 'Undangan: Rapat Koordinasi 20 Nov', waktu: '3 hari lalu', baca: true, type: 'info' },
  { id: 'n4', judul: 'Output 1.2.2 diperbarui oleh Kemenkeu', waktu: '5 hari lalu', baca: true, type: 'info' },
];

/* ----------------------------------------------------------------
   Recent Activity (Dashboard)
   ---------------------------------------------------------------- */
const INITIAL_AKTIVITAS_DATA = [
  { output: 'Output 1.2.2 — Digitalisasi Sistem Kepabeanan', kl: 'Kemenkeu', progress: 80, tanggal: '2026-11-12', status: 'proses' },
  { output: 'Output 1.1.1 — Pembangunan Terminal Peti Kemas', kl: 'Kemenhub', progress: 65, tanggal: '2026-11-10', status: 'proses' },
  { output: 'Output 2.2.1 — Peta Jalan Industri TPT', kl: 'Kemenperin', progress: 80, tanggal: '2026-11-01', status: 'proses' },
  { output: 'Output 2.2.2 — Fasilitasi Ekspor Manufaktur', kl: 'Kemendag', progress: 65, tanggal: '2026-11-08', status: 'proses' },
  { output: 'Output 1.2.1 — Pembangunan PLB Regional', kl: 'Kemenkeu', progress: 50, tanggal: '2026-11-05', status: 'proses' },
  { output: 'Output 1.1.3 — Regulasi Konektivitas Maritim', kl: 'Kemenhub', progress: 100, tanggal: '2026-09-15', status: 'selesai' },
];

let AKTIVITAS_DATA = loadFromStorage('simonev_aktivitas', INITIAL_AKTIVITAS_DATA);
function saveAktivitasData() { saveToStorage('simonev_aktivitas', AKTIVITAS_DATA); }

function resetAllData() {
  if (typeof sessionStorage !== 'undefined') {
    sessionStorage.removeItem('simonev_strategi');
    sessionStorage.removeItem('simonev_riwayat');
    sessionStorage.removeItem('simonev_bukti');
    sessionStorage.removeItem('simonev_aktivitas');
  }
  STRATEGI_DATA = JSON.parse(JSON.stringify(INITIAL_STRATEGI_DATA));
  RIWAYAT_DATA = JSON.parse(JSON.stringify(INITIAL_RIWAYAT_DATA));
  BUKTI_DUKUNG_DATA = JSON.parse(JSON.stringify(INITIAL_BUKTI_DATA));
  AKTIVITAS_DATA = JSON.parse(JSON.stringify(INITIAL_AKTIVITAS_DATA));
}

/* ----------------------------------------------------------------
   Computed Stats
   ---------------------------------------------------------------- */
function getStats(klCode = null) {
  let outputs = STRATEGI_DATA.flatMap(s => s.programs.flatMap(p => p.outputs));
  let strCount = STRATEGI_DATA.length;
  let progCount = STRATEGI_DATA.reduce((s, str) => s + str.programs.length, 0);

  if (klCode) {
    outputs = outputs.filter(o => o.kl === klCode);
    const activeStrategies = STRATEGI_DATA.filter(s => 
      s.programs.some(p => p.outputs.some(o => o.kl === klCode))
    );
    strCount = activeStrategies.length;
    progCount = activeStrategies.reduce((sum, s) => {
      return sum + s.programs.filter(p => p.outputs.some(o => o.kl === klCode)).length;
    }, 0);
  }

  const totalOutput = outputs.length;
  const selesai = outputs.filter(o => o.progress === 100).length;
  const proses  = outputs.filter(o => o.progress > 0 && o.progress < 100).length;
  const belum   = outputs.filter(o => o.progress === 0).length;
  const totalProgress = outputs.reduce((sum, o) => sum + o.progress, 0);
  const avgProgress = totalOutput > 0 ? Math.round(totalProgress / totalOutput) : 0;

  return {
    totalStrategi: strCount,
    totalProgram: progCount,
    totalOutput,
    avgProgress,
    selesai,
    proses,
    belum,
  };
}

function getProgressPerStrategi(klCode = null) {
  return STRATEGI_DATA.map(s => {
    let outputs = s.programs.flatMap(p => p.outputs);
    if (klCode) {
      outputs = outputs.filter(o => o.kl === klCode);
    }
    const avg = outputs.length > 0 ? Math.round(outputs.reduce((sum, o) => sum + o.progress, 0) / outputs.length) : 0;
    return { nama: `Strategi ${s.no}`, progress: avg, fullNama: s.nama, count: outputs.length };
  }).filter(s => !klCode || s.count > 0);
}

function getProgressPerKL() {
  const result = {};
  KL_LIST.forEach(kl => { result[kl.code] = { nama: kl.short, totalProgress: 0, count: 0 }; });
  STRATEGI_DATA.flatMap(s => s.programs.flatMap(p => p.outputs)).forEach(o => {
    if (result[o.kl]) {
      result[o.kl].totalProgress += o.progress;
      result[o.kl].count++;
    }
  });
  return Object.values(result).map(r => ({
    nama: r.nama,
    avg: r.count > 0 ? Math.round(r.totalProgress / r.count) : 0
  })).filter(r => r.avg > 0 || true);
}

/* ----------------------------------------------------------------
   Session / Auth state (in-memory)
   ---------------------------------------------------------------- */
const SESSION = {
  currentUser: null,

  login(usernameOrId) {
    const user = USERS.find(u => u.username === usernameOrId || u.id === usernameOrId);
    if (user) {
      this.currentUser = user;
      sessionStorage.setItem('currentUserId', user.id);
      return true;
    }
    return false;
  },

  logout() {
    this.currentUser = null;
    sessionStorage.removeItem('currentUserId');
    window.location.href = 'index.html';
  },

  restore() {
    const id = sessionStorage.getItem('currentUserId');
    if (id) {
      this.currentUser = USERS.find(u => u.id === id) || null;
    }
    return this.currentUser;
  },

  isAdmin() {
    return this.currentUser && this.currentUser.roleCode === 'admin';
  },

  filterOutputsByRole(outputs) {
    if (this.isAdmin()) return outputs;
    if (!this.currentUser) return [];
    return outputs.filter(o => o.kl === this.currentUser.klCode);
  },
};
