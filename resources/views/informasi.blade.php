@extends('layouts.app')

@section('title', 'Informasi')
@section('heading', 'Informasi & Pedoman')

@section('content')
<div class="page-header">
    <h1 class="page-title">Informasi dan Sumber Data</h1>
    <p class="page-subtitle">Rujukan regulasi, berita dan pemberitahuan resmi, status periode pelaporan, serta ringkasan struktur master.</p>
</div>

<section class="card hero-banner" style="margin-bottom:18px">
    <div class="card-body row spread">
        <div>
            <div class="hero-eyebrow">Status Periode Pelaporan Saat Ini</div>
            @if($openPeriods->isNotEmpty())
                <h2 style="margin:6px 0 4px;font-size:20px">Periode Terbuka: {{ $openPeriods->map(fn($p) => $p->name.' '.$p->year)->join(', ') }}</h2>
                <p class="hero-sub">Operator K/L Penanggung Jawab dapat langsung menginput progres dan mengunggah bukti dukung untuk setiap Keluaran yang menjadi tanggung jawabnya.</p>
            @else
                <h2 style="margin:6px 0 4px;font-size:20px">Pelaporan Bulanan Siap Digunakan</h2>
                <p class="hero-sub">Operator K/L Penanggung Jawab dapat langsung membuka menu Monitoring &amp; Evaluasi untuk memperbarui progres dan mengunggah bukti dukung.</p>
            @endif
        </div>
        <div class="row" style="flex-shrink:0">
            <a class="btn btn-sm hero-btn-primary" href="{{ route('monev') }}">Buka Monev</a>
        </div>
    </div>
</section>

<section class="card" id="berita-pemberitahuan" style="margin-bottom:18px">
    <div class="card-header row spread">
        <div>
            <h2 class="section-title" style="margin:0">Berita &amp; Pemberitahuan</h2>
            <p class="muted small" style="margin-top:2px">Informasi resmi, pengumuman koordinasi, dan dokumen pendukung dari Administrator Kemenko.</p>
        </div>
        <span class="badge badge-neutral tabular-nums">{{ $announcements->count() }} item</span>
    </div>
    <div class="card-body stack">
        @if(auth()->user()->isAdmin())
            <form method="POST" enctype="multipart/form-data" action="{{ route('informasi.announcements.store') }}" class="stack" style="padding:16px;background:#F8FAFC;border:1px solid var(--border);border-radius:12px">
                @csrf
                <strong>Unggah Berita / Pemberitahuan Baru</strong>
                <div class="form-grid">
                    <div class="form-group">
                        <label class="form-label" for="announcement-title">Judul berita / pemberitahuan</label>
                        <input class="form-control" id="announcement-title" name="title" value="{{ old('title') }}" maxlength="255" required placeholder="Contoh: Jadwal Rapat Koordinasi Logistik Nasional">
                    </div>
                    <div class="form-group">
                        <label class="form-label" for="announcement-category">Kategori</label>
                        <select class="form-control" id="announcement-category" name="category" required>
                            @foreach(['Pemberitahuan', 'Berita', 'Dokumen'] as $category)
                                <option value="{{ $category }}" @selected(old('category', 'Pemberitahuan') === $category)>{{ $category }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
                <div class="form-group">
                    <label class="form-label" for="announcement-content">Isi pemberitahuan / berita</label>
                    <textarea class="form-control" id="announcement-content" name="content" rows="3" maxlength="10000" placeholder="Tulis informasi, arahan, atau keterangan dokumen untuk seluruh K/L...">{{ old('content') }}</textarea>
                </div>
                <div class="form-grid form-grid-2">
                    <div class="form-group">
                        <label class="form-label" for="announcement-attachment">Lampiran berkas atau gambar (opsional)</label>
                        <input class="form-control" id="announcement-attachment" type="file" name="attachment" accept=".pdf,.docx,.xlsx,.zip,.jpg,.jpeg,.png">
                        <span class="form-hint">Maksimal 25 MB; PDF, DOCX, XLSX, ZIP, JPG, JPEG, PNG.</span>
                    </div>
                    <div class="form-group" style="display:flex;align-items:flex-end">
                        <button class="btn btn-primary" type="submit">Publikasikan Pemberitahuan</button>
                    </div>
                </div>
            </form>
        @endif

        @forelse($announcements as $announcement)
            @php($canPreview = $announcement->mime_type === 'application/pdf' || str_starts_with((string) $announcement->mime_type, 'image/'))
            <article style="padding:14px 16px;border:1px solid var(--border);border-radius:12px;background:var(--surface)">
                <div class="row spread" style="gap:10px;align-items:flex-start">
                    <div>
                        <div class="row" style="gap:8px;margin-bottom:4px">
                            <span class="badge {{ $announcement->category === 'Berita' ? 'badge-info' : ($announcement->category === 'Dokumen' ? 'badge-primary' : 'badge-warning') }}">{{ $announcement->category }}</span>
                            <span class="muted small">{{ ($announcement->published_at ?? $announcement->created_at)->format('d M Y H:i') }} · {{ $announcement->author?->name ?? 'Administrator Kemenko' }}</span>
                        </div>
                        <h3 style="font-size:15px;font-weight:700;margin:0">{{ $announcement->title }}</h3>
                    </div>
                    @if(auth()->user()->isAdmin())
                        <form method="POST" action="{{ route('informasi.announcements.destroy', $announcement) }}" onsubmit="return confirm('Hapus berita atau pemberitahuan ini?')">
                            @csrf
                            @method('DELETE')
                            <button class="btn btn-outline btn-sm" type="submit">Hapus</button>
                        </form>
                    @endif
                </div>
                @if($announcement->content)
                    <p style="margin:8px 0 0;white-space:pre-line;line-height:1.6">{{ $announcement->content }}</p>
                @endif
                @if($announcement->path)
                    <div class="row" style="margin-top:10px;gap:10px">
                        <a class="btn btn-outline btn-sm" href="{{ route('informasi.announcements.download', $announcement) }}">Unduh: {{ $announcement->original_name }}</a>
                        @if($canPreview)
                            <a class="small" href="{{ route('informasi.announcements.download', [$announcement, 'preview' => 1]) }}" target="_blank" rel="noopener">Pratinjau</a>
                        @endif
                        <span class="muted small tabular-nums">{{ number_format($announcement->size_bytes / 1048576, 2) }} MB</span>
                    </div>
                @endif
            </article>
        @empty
            <p class="muted">Belum ada berita atau pemberitahuan yang dipublikasikan.</p>
        @endforelse
    </div>
</section>

<div class="grid-2" style="margin-bottom:18px">
    <section class="card">
        <div class="card-header"><h2 class="section-title" style="margin:0">Peraturan Presiden</h2></div>
        <div class="card-body stack">
            <p><strong>Peraturan Presiden Nomor 41 Tahun 2026 tentang Penguatan Logistik Nasional</strong></p>
            <p class="muted">Struktur hierarki, target waktu penyelesaian, serta relasi Penanggung Jawab dan Instansi Terkait bersumber langsung dari Lampiran Perpres beserta nomor halaman sumbernya.</p>
            <div class="info-summary-grid">
                <div class="info-stat-tile tabular-nums"><strong>{{ $masterSummary['strategies'] }}</strong><span>Strategi</span></div>
                <div class="info-stat-tile tabular-nums"><strong>{{ $masterSummary['programs'] }}</strong><span>Program</span></div>
                <div class="info-stat-tile tabular-nums"><strong>{{ $masterSummary['activities'] }}</strong><span>Kegiatan</span></div>
                <div class="info-stat-tile tabular-nums"><strong>{{ $masterSummary['outputs'] }}</strong><span>Keluaran</span></div>
                <div class="info-stat-tile tabular-nums"><strong>{{ $masterSummary['institutions'] }}</strong><span>Instansi</span></div>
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
            <div class="notice">Operator K/L Penanggung Jawab dapat langsung menginput capaian dan melampirkan bukti dukung pada periode bulanan yang terbuka tanpa perlu menunggu pengaturan deadline per Keluaran.</div>
            <div class="notice">Bukti dukung mendukung berkas hingga 25 MB (PDF, DOCX, XLSX, ZIP, JPG, JPEG, PNG). Instansi Terkait dapat mengikuti perkembangan, memberi review internal, dan mengunggah dokumen pendukung melalui tab Diskusi.</div>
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
