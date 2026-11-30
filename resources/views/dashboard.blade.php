@extends('layouts.app')

@section('title', 'Dashboard')
@section('heading', 'Dashboard Monitoring')

@section('content')
<div class="page-header">
    <h1 class="page-title">Selamat datang, {{ auth()->user()->name }}</h1>
    <p class="page-subtitle">Ringkasan pemantauan Rencana Aksi Penguatan Logistik Nasional.</p>
</div>
@if(session('password_reminder'))
    <div class="notice notice-warning dashboard-password-reminder" role="status">
        <span>Kata sandi awal atau sementara masih digunakan. Demi keamanan, disarankan untuk menggantinya.</span>
        <div class="row">
            <a class="btn btn-outline btn-sm" href="{{ route('password.change') }}">Ganti kata sandi</a>
            <button class="btn btn-outline btn-sm" type="button" aria-label="Tutup pengingat" onclick="this.closest('.dashboard-password-reminder').remove()">Nanti</button>
        </div>
    </div>
@endif

<section class="kpi-grid dashboard-kpi-grid">
    <article class="card kpi-card dashboard-kpi-card"><div class="kpi-label dashboard-kpi-label">Strategi terpantau</div><div class="kpi-value">{{ $strategies->count() }}</div></article>
    <article class="card kpi-card dashboard-kpi-card"><div class="kpi-label dashboard-kpi-label">Program terpantau</div><div class="kpi-value">{{ $programCount }}</div></article>
    <article class="card kpi-card dashboard-kpi-card"><div class="kpi-label dashboard-kpi-label">Keluaran dalam kewenangan</div><div class="kpi-value">{{ $outputs->count() }}</div></article>
    <article class="card kpi-card dashboard-kpi-card"><div class="kpi-label dashboard-kpi-label">Keluaran dengan progres resmi</div><div class="kpi-value">{{ $reportedCount }}</div></article>
    <article class="card kpi-card dashboard-kpi-card"><div class="kpi-label dashboard-kpi-label">Selesai</div><div class="kpi-value">{{ $completedCount }}</div></article>
    <article class="card kpi-card dashboard-kpi-card"><div class="kpi-label dashboard-kpi-label">Dalam proses</div><div class="kpi-value">{{ $inProgressCount }}</div></article>
    <article class="card kpi-card dashboard-kpi-card"><div class="kpi-label dashboard-kpi-label">Belum ada progres resmi</div><div class="kpi-value">{{ $unreportedCount }}</div></article>
</section>

<div class="dashboard-chart-grid">
    <section class="card chart-card">
        <div class="card-header"><h2 class="section-title" style="margin:0">Progres per Strategi</h2></div>
        <div class="card-body stack">
            @forelse($strategies as $item)
                <div>
                    <div class="row spread small"><strong>Strategi {{ $item['strategy']->official_number }}</strong><span>{{ $item['reported'] }}/{{ $item['total'] }} dilaporkan</span></div>
                    <div class="muted small" style="margin:4px 0 8px">{{ $item['strategy']->name }}</div>
                    <div class="small">Terlaksana {{ $item['completed'] }} · Dalam proses {{ $item['in_progress'] }}</div>
                </div>
            @empty
                <p class="muted">Belum ada data dalam kewenangan akun ini.</p>
            @endforelse
        </div>
    </section>
    <section class="card chart-card">
        <div class="card-header"><h2 class="section-title" style="margin:0">Status Keluaran</h2></div>
        <div class="card-body">
            @php($total = $outputs->count())
            @php($doneRatio = $total ? $donutCompleted / $total * 100 : 0)
            @php($processRatio = $total ? $donutInProgress / $total * 100 : 0)
            <div class="dashboard-status-content">
                <div class="donut" style="background:conic-gradient(#16A34A 0% {{ $doneRatio }}%,#3184DB {{ $doneRatio }}% {{ $doneRatio + $processRatio }}%,#CBD5E1 {{ $doneRatio + $processRatio }}% 100%)">
                    <div class="donut-center"><strong>{{ $total }}</strong><span class="muted small">Keluaran</span></div>
                </div>
                <div class="legend">
                    <div><span style="--legend:#16A34A"></span>Selesai <strong>{{ $donutCompleted }}</strong></div>
                    <div><span style="--legend:#3184DB"></span>Dalam proses <strong>{{ $donutInProgress }}</strong></div>
                    <div><span style="--legend:#CBD5E1"></span>Belum ada progres resmi <strong>{{ $donutWaiting }}</strong></div>
                    <div><span style="--legend:#EAB308"></span>Belum / tidak terlaksana <strong>{{ $notExecutedCount }}</strong></div>
                </div>
            </div>
        </div>
    </section>
    <section class="card chart-card dashboard-institution-card">
        <div class="card-header"><h2 class="section-title" style="margin:0">Keluaran PJ dengan Progres Resmi</h2></div>
        <div class="card-body">
            @if($institutionProgress->isEmpty())
                <p class="muted small">Belum ada progres resmi yang ditetapkan.</p>
            @else
                <div class="institution-progress-grid">
                    @foreach($institutionProgress as $item)
                        <div class="institution-progress-item">
                            <span class="institution-progress-name">{{ $item['institution']->name }}</span>
                            <div class="institution-progress-track" role="img" aria-label="{{ $item['reported'] }} dari {{ $item['total'] }} Keluaran memiliki progres resmi">
                                <span class="institution-progress-fill" style="--progress-width:{{ $item['total'] ? $item['reported'] / $item['total'] * 100 : 0 }}%"></span>
                            </div>
                            <span class="institution-progress-value">{{ $item['reported'] }} / {{ $item['total'] }}</span>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>
    </section>
</div>
<div class="grid-2">
    <section class="card">
        <div class="card-header"><h2 class="section-title" style="margin:0">Aktivitas Terkini</h2></div>
        <div class="card-body table-wrap">
            <table class="data-table">
                <thead><tr><th>Aktivitas</th><th>Pengguna</th><th>Waktu</th></tr></thead>
                <tbody>
                @forelse($activities as $activity)
                    <tr><td>{{ str_replace(['report.', '_'], ['', ' '], $activity->event) }}</td><td>{{ $activity->user?->name ?? 'Pengguna tidak tersedia' }}</td><td>{{ $activity->created_at->format('d M Y H:i') }}</td></tr>
                @empty
                    <tr><td colspan="3" class="muted">Belum ada pembaruan laporan.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </section>
    <section class="card">
        <div class="card-header"><h2 class="section-title" style="margin:0">Informasi & Aksi Cepat</h2></div>
        <div class="card-body stack">
            <p class="muted">Lihat kebijakan periode aktif dan status peninjauan laporan pada halaman Informasi.</p>
            <div class="row"><a class="btn btn-primary btn-sm" href="{{ route('monev') }}">Lihat Monev</a><a class="btn btn-outline btn-sm" href="{{ route('informasi') }}">Pusat Informasi</a></div>
            @if(auth()->user()->isAdmin())<a class="small" href="{{ route('admin.periods') }}">Kelola periode pelaporan</a>@endif
        </div>
    </section>
</div>
@endsection
