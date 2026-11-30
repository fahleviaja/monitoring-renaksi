@extends('layouts.app')

@section('title', 'Informasi')
@section('heading', 'Informasi & Pedoman')

@section('content')
<div class="page-header">
    <h1 class="page-title">Informasi dan Sumber Data</h1>
    <p class="page-subtitle">Rujukan regulasi, status periode pelaporan aktif, ringkasan struktur master, serta ketentuan operasional sistem.</p>
</div>

<section class="card hero-banner" style="margin-bottom:18px">
    <div class="card-body row spread">
        <div>
            <div class="hero-eyebrow">Status Periode Pelaporan Saat Ini</div>
            @if($openPeriods->isNotEmpty())
                <h2 style="margin:6px 0 4px;font-size:20px">Periode Terbuka: {{ $openPeriods->map(fn($p) => $p->name.' '.$p->year)->join(', ') }}</h2>
                <p class="hero-sub">Operator K/L Penanggung Jawab dapat menginput progres dan bukti dukung sesuai deadline masing-masing Keluaran.</p>
            @else
                <h2 style="margin:6px 0 4px;font-size:20px">Belum Ada Periode Pelaporan Terbuka</h2>
                <p class="hero-sub">Administrator Kemenko perlu membuka periode bulanan dan mengatur deadline Keluaran sebelum pelaporan dimulai.</p>
            @endif
        </div>
        <div class="row">
            <a class="btn btn-sm" style="background:#fff;color:#0F2942;border-color:#fff" href="{{ route('monev') }}">Buka Monev</a>
            @if(auth()->user()->isAdmin())
                <a class="btn btn-outline btn-sm" style="color:#fff;border-color:rgba(255,255,255,.5)" href="{{ route('admin.periods') }}">Kelola Periode</a>
            @endif
        </div>
    </div>
</section>

<div class="grid-2" style="margin-bottom:18px">
    <section class="card">
        <div class="card-header"><h2 class="section-title" style="margin:0">Peraturan Presiden</h2></div>
        <div class="card-body stack">
            <p><strong>Peraturan Presiden Nomor 41 Tahun 2026 tentang Penguatan Logistik Nasional</strong></p>
            <p class="muted">Struktur hierarki, target waktu penyelesaian, serta relasi Penanggung Jawab dan Instansi Terkait bersumber langsung dari Lampiran Perpres beserta nomor halaman sumbernya.</p>
            <div class="kpi-grid" style="grid-template-columns:repeat(auto-fit,minmax(100px,1fr));gap:10px">
                <div class="notice tabular-nums"><strong style="font-size:18px;display:block">{{ $masterSummary['strategies'] }}</strong><span class="small">Strategi</span></div>
                <div class="notice tabular-nums"><strong style="font-size:18px;display:block">{{ $masterSummary['programs'] }}</strong><span class="small">Program</span></div>
                <div class="notice tabular-nums"><strong style="font-size:18px;display:block">{{ $masterSummary['activities'] }}</strong><span class="small">Kegiatan</span></div>
                <div class="notice tabular-nums"><strong style="font-size:18px;display:block">{{ $masterSummary['outputs'] }}</strong><span class="small">Keluaran</span></div>
                <div class="notice tabular-nums"><strong style="font-size:18px;display:block">{{ $masterSummary['institutions'] }}</strong><span class="small">Instansi</span></div>
            </div>
            @if($hasPerpresPdf)
                <div><a class="btn btn-primary btn-sm" href="{{ route('informasi.perpres-pdf') }}" target="_blank" rel="noopener">Buka Dokumen Perpres 41/2026 (PDF)</a></div>
            @else
                <p class="muted small">Berkas PDF rujukan lokal belum ditempatkan di <code>bahan/perpres-41-2026.pdf</code>.</p>
            @endif
        </div>
    </section>

    <section class="card">
        <div class="card-header"><h2 class="section-title" style="margin:0">Ketentuan Operasional</h2></div>
        <div class="card-body stack">
            <div class="notice">Periode pelaporan dibuat per bulan oleh administrator Kemenko. Deadline dan batas revisi diatur per Keluaran dan terpisah dari target penyelesaian Perpres.</div>
            <div class="notice">Operator K/L Penanggung Jawab menginput capaian dan melampirkan bukti dukung (maks. 25 MB: PDF, DOCX, XLSX, ZIP, JPG, JPEG, PNG). Instansi Terkait dapat mengikuti perkembangan, memberi review internal, dan berdiskusi.</div>
            <div class="notice">Setiap laporan ditinjau oleh admin Kemenko. Untuk Keluaran lintas PJ, admin menetapkan satu nilai progres resmi secara manual setelah memeriksa seluruh kontribusi yang masuk.</div>
            <div class="notice">Rekap triwulanan menampilkan progres resmi masing-masing dari tiga bulan dalam triwulan terpilih tanpa menghitung rata-rata progres.</div>
        </div>
    </section>
</div>

<section class="card">
    <div class="card-header"><h2 class="section-title" style="margin:0" id="timeline-title">Lini Masa Periode Pelaporan</h2></div>
    <div class="card-body table-wrap" role="region" tabindex="0" aria-labelledby="timeline-title">
        <table class="data-table">
            <thead><tr><th scope="col">Periode</th><th scope="col">Rentang Kalender</th><th scope="col">Status</th></tr></thead>
            <tbody>
            @forelse($allPeriods as $period)
                <tr>
                    <td><strong>{{ $period->name }} {{ $period->year }}</strong></td>
                    <td class="tabular-nums">{{ $period->starts_at?->format('d/m/Y') ?? '—' }} – {{ $period->ends_at?->format('d/m/Y') ?? '—' }}</td>
                    <td><span class="badge {{ $period->status === 'open' ? 'badge-success' : 'badge-neutral' }}">{{ $period->status === 'open' ? 'Dibuka' : 'Ditutup' }}</span></td>
                </tr>
            @empty
                <tr><td colspan="3" class="muted">Belum ada periode pelaporan yang dibuat.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</section>
@endsection
