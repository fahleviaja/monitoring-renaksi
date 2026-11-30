@extends('layouts.app')

@section('title', 'Informasi')
@section('heading', 'Informasi & Pedoman')

@section('content')
<div class="page-header"><h1 class="page-title">Informasi dan Sumber Data</h1><p class="page-subtitle">Rujukan regulasi serta catatan pengelolaan aplikasi.</p></div>
<div class="grid-2">
    <section class="card"><div class="card-header"><h2 class="section-title" style="margin:0">Peraturan Presiden</h2></div><div class="card-body">
        <p><strong>Peraturan Presiden Nomor 41 Tahun 2026 tentang Penguatan Logistik Nasional</strong></p>
        <p class="muted" style="margin-top:8px">Struktur, keluaran, dan relasi Penanggung Jawab/Instansi Terkait mengikuti Lampiran Perpres. Setiap data menyimpan nomor halaman sumber. Hak akses operator mengikuti seluruh relasi Penanggung Jawab tanpa verifikasi admin.</p>
        <p class="small" style="margin-top:12px">Sumber dokumen lokal: <code>bahan/perpres-41-2026.pdf</code></p>
    </div></section>
    <section class="card"><div class="card-header"><h2 class="section-title" style="margin:0">Ketentuan Operasional Sementara</h2></div><div class="card-body stack">
        <div class="notice">Periode pelaporan dibuat per bulan oleh administrator. Deadline dan batas revisi diatur berbeda untuk setiap Keluaran dan terpisah dari target penyelesaian Perpres.</div>
        <div class="notice">Progres yang tampil pada rekap merupakan laporan berstatus Disetujui. Draf dan laporan menunggu tinjauan tidak mengubah capaian aktif.</div>
        <div class="notice">Setiap pengiriman wajib memiliki bukti dukung dan ditinjau admin Kemenko Perekonomian. Pengiriman dan hasil revisi tersimpan sebagai riwayat.</div>
        <div class="notice">Rekap triwulanan menampilkan data masing-masing dari tiga bulan; sistem tidak menghitung rata-rata progres.</div>
    </div></section>
</div>
@endsection
