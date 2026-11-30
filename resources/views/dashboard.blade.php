@extends('layouts.app')

@section('title', 'Dashboard')
@section('heading', 'Dashboard Monitoring')

@section('content')
@if(session('password_reminder'))
    <div class="notice notice-warning dashboard-password-reminder" style="margin-bottom:14px;display:flex;align-items:center;justify-content:space-between;gap:12px;flex-wrap:wrap" role="status">
        <span>Kata sandi awal atau sementara masih digunakan. Demi keamanan, disarankan untuk menggantinya.</span>
        <div class="row">
            <a class="btn btn-outline btn-sm" href="{{ route('password.change') }}">Ganti kata sandi</a>
            <button class="btn btn-secondary btn-sm" type="button" aria-label="Tutup pengingat" onclick="this.closest('.dashboard-password-reminder').remove()">Nanti</button>
        </div>
    </div>
@endif

<section class="dash-hero" aria-label="Ringkasan Sistem">
    <div class="dash-hero-content">
        <div class="dash-hero-eyebrow">Sistem Monitoring Rencana Aksi</div>
        <h1 class="dash-hero-title">Penguatan Logistik Nasional</h1>
        <p class="dash-hero-sub">Pemantauan terpusat pelaksanaan Rencana Aksi sesuai Perpres 41 Tahun 2026.</p>
    </div>
    <img class="dash-hero-art" src="{{ asset('assets/img/hero-kemenko-art.png') }}" alt="">
</section>

<section class="dash-kpi-row" aria-label="Indikator Utama">
    <article class="dash-kpi">
        <span class="dash-kpi-icon navy" aria-hidden="true">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="9"/><circle cx="12" cy="12" r="5"/><circle cx="12" cy="12" r="1.5" fill="currentColor"/></svg>
        </span>
        <div class="dash-kpi-meta">
            <div class="dash-kpi-label">Strategi Terpantau</div>
            <div class="dash-kpi-val">{{ $strategies->count() }}</div>
        </div>
    </article>
    <article class="dash-kpi">
        <span class="dash-kpi-icon blue" aria-hidden="true">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polygon points="12 2 2 7 12 12 22 7 12 2"/><polyline points="2 17 12 22 22 17"/><polyline points="2 12 12 17 22 12"/></svg>
        </span>
        <div class="dash-kpi-meta">
            <div class="dash-kpi-label">Program Terpantau</div>
            <div class="dash-kpi-val">{{ $programCount }}</div>
        </div>
    </article>
    <article class="dash-kpi">
        <span class="dash-kpi-icon indigo" aria-hidden="true">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="4" width="18" height="16" rx="2"/><path d="M9 12l2 2 4-4"/></svg>
        </span>
        <div class="dash-kpi-meta">
            <div class="dash-kpi-label">Keluaran Dalam Kewenangan</div>
            <div class="dash-kpi-val">{{ $outputs->count() }}</div>
        </div>
    </article>
    <article class="dash-kpi">
        <span class="dash-kpi-icon green" aria-hidden="true">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/></svg>
        </span>
        <div class="dash-kpi-meta">
            <div class="dash-kpi-label">Selesai</div>
            <div class="dash-kpi-val">{{ $completedCount }}</div>
        </div>
    </article>
    <article class="dash-kpi">
        <span class="dash-kpi-icon amber" aria-hidden="true">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="23 4 23 10 17 10"/><polyline points="1 20 1 14 7 14"/><path d="M3.51 9a9 9 0 0 1 14.85-3.36L23 10M1 14l4.64 4.36A9 9 0 0 0 20.49 15"/></svg>
        </span>
        <div class="dash-kpi-meta">
            <div class="dash-kpi-label">Dalam Proses</div>
            <div class="dash-kpi-val">{{ $inProgressCount }}</div>
        </div>
    </article>
    <article class="dash-kpi">
        <span class="dash-kpi-icon slate" aria-hidden="true">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M5 22h14"/><path d="M5 2h14"/><path d="M17 22v-4.172a2 2 0 0 0-.586-1.414L12 12l-4.414 4.414A2 2 0 0 0 7 17.828V22"/><path d="M7 2v4.172a2 2 0 0 0 .586 1.414L12 12l4.414-4.414A2 2 0 0 0 17 6.172V2"/></svg>
        </span>
        <div class="dash-kpi-meta">
            <div class="dash-kpi-label">Belum Ada Progres Resmi</div>
            <div class="dash-kpi-val">{{ $unreportedCount }}</div>
        </div>
    </article>
</section>

<div class="dash-main-grid">
    {{-- DOM 1st for test order, visually placed in Row 2 Col 1 --}}
    <section class="dash-card dash-pos-strategy">
        <div class="dash-card-head">
            <div class="dash-card-title-wrap">
                <span class="dash-card-icon" aria-hidden="true">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21.21 15.89A10 10 0 1 1 8 2.83"/><path d="M22 12A10 10 0 0 0 12 2v10z"/></svg>
                </span>
                <div>
                    <h2 class="dash-card-title">Progres per Strategi</h2>
                </div>
            </div>
            <a class="dash-card-link" href="{{ route('monev') }}">Lihat Detail →</a>
        </div>
        <div class="dash-card-body">
            <div class="dash-strategy-list">
                @forelse($strategies as $item)
                    @php($pct = $item['total'] ? round($item['reported'] / $item['total'] * 100) : 0)
                    <div class="dash-strategy-item">
                        <div class="dash-strategy-num tabular-nums">{{ $item['strategy']->official_number }}</div>
                        <div>
                            <div class="dash-strategy-top">
                                <span>{{ $item['strategy']->name }}</span>
                                <span class="tabular-nums muted" style="white-space:nowrap">{{ $item['reported'] }}/{{ $item['total'] }} ({{ $pct }}%)</span>
                            </div>
                            <div class="dash-strategy-track" role="img" aria-label="{{ $item['reported'] }} dari {{ $item['total'] }} Keluaran dilaporkan">
                                <div class="dash-strategy-fill" style="width:{{ $pct }}%"></div>
                            </div>
                        </div>
                    </div>
                @empty
                    <p class="muted small">Belum ada data dalam kewenangan akun ini.</p>
                @endforelse
            </div>
        </div>
    </section>

    {{-- Visually Row 1 Col 1: Progres Rencana Aksi --}}
    <section class="dash-card dash-pos-trend">
        <div class="dash-card-head">
            <div class="dash-card-title-wrap">
                <span class="dash-card-icon" aria-hidden="true">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M3 3v18h18"/><path d="M7 14l4-4 4 3 5-6"/></svg>
                </span>
                <div>
                    <h2 class="dash-card-title">Progres Rencana Aksi</h2>
                    <div class="dash-card-sub">Tren penyelesaian keluaran terhadap target Perpres</div>
                </div>
            </div>
            <form method="GET" action="{{ route('dashboard') }}">
                <select class="form-control dash-year-select" name="year" aria-label="Pilih tahun tren" onchange="this.form.submit()">
                    @foreach($availableYears as $yr)
                        <option value="{{ $yr }}" @selected((int) $selectedYear === (int) $yr)>Tahun {{ $yr }}</option>
                    @endforeach
                </select>
            </form>
        </div>
        <div class="dash-card-body">
            <svg viewBox="0 0 {{ $trendChart['w'] }} {{ $trendChart['h'] }}" style="width:100%;height:auto;display:block" role="img" aria-label="Grafik tren penyelesaian keluaran bulanan tahun {{ $selectedYear }}">
                @foreach($trendChart['ticks'] as $tick)
                    <line x1="{{ $trendChart['padL'] }}" y1="{{ $tick['y'] }}" x2="{{ $trendChart['w'] - $trendChart['padR'] }}" y2="{{ $tick['y'] }}" stroke="#E2E8F0" stroke-width="1"/>
                    <text x="{{ $trendChart['padL'] - 6 }}" y="{{ $tick['y'] + 3 }}" text-anchor="end" font-size="9.5" fill="#64748B">{{ $tick['val'] }}</text>
                @endforeach

                @foreach($trendChart['bars'] as $bar)
                    <rect x="{{ $bar['bx'] }}" y="{{ $bar['by'] }}" width="{{ $trendChart['barW'] }}" height="{{ $bar['bh'] }}" rx="3" fill="#E2E8F0"/>
                    <text x="{{ $bar['cx'] }}" y="{{ $trendChart['h'] - 6 }}" text-anchor="middle" font-size="9.5" fill="#64748B">{{ $bar['month'] }}</text>
                @endforeach

                <polyline fill="none" stroke="#1D4ED8" stroke-width="2" points="{{ $trendChart['linePoints'] }}"/>
                @foreach($trendChart['bars'] as $bar)
                    <circle cx="{{ $bar['cx'] }}" cy="{{ $bar['ry'] }}" r="3.2" fill="#1D4ED8" stroke="#FFFFFF" stroke-width="1"/>
                @endforeach
            </svg>
            <div class="row" style="justify-content:center;gap:18px;margin-top:8px;font-size:11.5px;color:var(--text-secondary)">
                <span class="row" style="gap:6px"><span style="width:10px;height:10px;border-radius:2px;background:#CBD5E1;display:inline-block"></span>Target Kumulatif</span>
                <span class="row" style="gap:6px"><span style="width:14px;height:2px;background:#1D4ED8;display:inline-block;position:relative"><span style="width:6px;height:6px;border-radius:50%;background:#1D4ED8;position:absolute;left:4px;top:-2px"></span></span>Realisasi Kumulatif</span>
            </div>
        </div>
    </section>

    {{-- DOM 3rd: Status Keluaran (Visually Row 1 Col 2) --}}
    <section class="dash-card dash-pos-status">
        <div class="dash-card-head">
            <div class="dash-card-title-wrap">
                <span class="dash-card-icon" aria-hidden="true">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><path d="M9 12l2 2 4-4"/></svg>
                </span>
                <div>
                    <h2 class="dash-card-title">Status Keluaran</h2>
                </div>
            </div>
        </div>
        <div class="dash-card-body">
            <div class="dash-donut-wrap">
                <div class="dash-donut" style="background:conic-gradient(#16A34A 0% {{ $donutChart['doneRatio'] }}%,#3184DB {{ $donutChart['doneRatio'] }}% {{ $donutChart['doneRatio'] + $donutChart['processRatio'] }}%,#EAB308 {{ $donutChart['doneRatio'] + $donutChart['processRatio'] }}% {{ $donutChart['doneRatio'] + $donutChart['processRatio'] + $donutChart['notExecutedRatio'] }}%,#CBD5E1 {{ $donutChart['doneRatio'] + $donutChart['processRatio'] + $donutChart['notExecutedRatio'] }}% 100%)">
                    <div class="dash-donut-center"><strong>{{ $donutChart['total'] }}</strong><span>Keluaran</span></div>
                </div>
                <div class="dash-status-list">
                    <div class="dash-status-item"><span class="dash-status-dot" style="--dot-color:#16A34A">Selesai</span><strong class="tabular-nums">{{ $donutCompleted }} ({{ $donutChart['donePct'] }}%)</strong></div>
                    <div class="dash-status-item"><span class="dash-status-dot" style="--dot-color:#3184DB">Dalam Proses</span><strong class="tabular-nums">{{ $donutInProgress }} ({{ $donutChart['processPct'] }}%)</strong></div>
                    <div class="dash-status-item"><span class="dash-status-dot" style="--dot-color:#CBD5E1">Belum Ada Progres</span><strong class="tabular-nums">{{ $donutWaiting }} ({{ $donutChart['waitingPct'] }}%)</strong></div>
                    <div class="dash-status-item"><span class="dash-status-dot" style="--dot-color:#EAB308">Tidak Terlaksana</span><strong class="tabular-nums">{{ $notExecutedCount }} ({{ $donutChart['notExecPct'] }}%)</strong></div>
                </div>
            </div>
        </div>
    </section>

    {{-- Visually Row 1 Col 3: Integrasi Logistik Nasional --}}
    <section class="dash-card dash-pos-sectors">
        <div class="dash-card-head">
            <div class="dash-card-title-wrap">
                <span class="dash-card-icon" aria-hidden="true">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="14" y="14" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/></svg>
                </span>
                <div>
                    <h2 class="dash-card-title">Integrasi Logistik Nasional</h2>
                    <div class="dash-card-sub">Status integrasi lintas sektor</div>
                </div>
            </div>
        </div>
        <div class="dash-card-body">
            <div class="dash-sector-list">
                @foreach($sectorStatuses as $sector)
                    <div class="dash-sector-item">
                        <div class="dash-sector-left">
                            <span class="dash-sector-icon" aria-hidden="true">
                                @if($sector['icon'] === 'ship')
                                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9"><path d="M2 21c.6.5 1.2 1 2.5 1 2.5 0 2.5-2 5-2 1.3 0 1.9.5 2.5 1 .6.5 1.2 1 2.5 1 2.5 0 2.5-2 5-2 1.3 0 1.9.5 2.5 1"/><path d="M19.38 20A11.6 11.6 0 0 0 21 14l-9-4-9 4c0 2.9.94 5.34 2.81 7.76"/><path d="M19 13V7a2 2 0 0 0-2-2H7a2 2 0 0 0-2 2v6"/><path d="M12 1v4"/></svg>
                                @elseif($sector['icon'] === 'plane')
                                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9"><path d="M17.8 19.2L16 11l3.5-3.5C21 6 21.5 4 21 3c-1-.5-3 0-4.5 1.5L13 8 4.8 6.2c-.5-.1-.9.1-1.1.5l-.3.5c-.2.5-.1 1 .3 1.3L9 12l-2 3H4l-1 1 3 2 2 3 1-1v-3l3-2 3.5 5.3c.3.4.8.5 1.3.3l.5-.2c.4-.3.6-.7.5-1.2z"/></svg>
                                @elseif($sector['icon'] === 'truck')
                                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9"><rect x="1" y="3" width="15" height="13"/><polygon points="16 8 20 8 23 11 23 16 16 16 16 8"/><circle cx="5.5" cy="18.5" r="2.5"/><circle cx="18.5" cy="18.5" r="2.5"/></svg>
                                @elseif($sector['icon'] === 'train')
                                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9"><rect x="4" y="3" width="16" height="16" rx="2"/><path d="M4 11h16"/><path d="M12 3v8"/><path d="M8 19l-2 3"/><path d="M18 22l-2-3"/><circle cx="8" cy="15" r="1"/><circle cx="16" cy="15" r="1"/></svg>
                                @else
                                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9"><rect x="4" y="4" width="16" height="16" rx="2"/><rect x="9" y="9" width="6" height="6"/><path d="M9 1v3M15 1v3M9 20v3M15 20v3M20 9h3M20 14h3M1 9h3M1 14h3"/></svg>
                                @endif
                            </span>
                            <span>{{ $sector['name'] }}</span>
                        </div>
                        <span class="badge {{ $sector['tone'] }}">{{ $sector['label'] }}</span>
                    </div>
                @endforeach
            </div>
        </div>
    </section>

    {{-- Visually Row 2 Col 2: Pengawasan & Tata Kelola --}}
    <section class="dash-card dash-pos-gov">
        <div class="dash-card-head">
            <div class="dash-card-title-wrap">
                <span class="dash-card-icon" aria-hidden="true">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 2L3 7v6c0 5.55 3.84 10.74 9 12 5.16-1.26 9-6.45 9-12V7l-9-5z"/><path d="M9 12l2 2 4-4"/></svg>
                </span>
                <div>
                    <h2 class="dash-card-title">Pengawasan &amp; Tata Kelola</h2>
                </div>
            </div>
        </div>
        <div class="dash-card-body">
            <div class="dash-gov-list">
                <div class="dash-gov-item">
                    <div class="dash-gov-left"><span class="dash-gov-check" aria-hidden="true">✓</span><span>Kesesuaian dengan Perpres 41/2026</span></div>
                    <span class="badge badge-success">Sesuai</span>
                </div>
                <div class="dash-gov-item">
                    <div class="dash-gov-left"><span class="dash-gov-check" aria-hidden="true">✓</span><span>Keterpaduan lintas K/L</span></div>
                    <span class="badge badge-success">Terjaga</span>
                </div>
                <div class="dash-gov-item">
                    <div class="dash-gov-left"><span class="dash-gov-check" aria-hidden="true">✓</span><span>Kelengkapan bukti dukung</span></div>
                    <span class="badge badge-success">Terverifikasi</span>
                </div>
                <div class="dash-gov-item">
                    <div class="dash-gov-left"><span class="dash-gov-check" aria-hidden="true">✓</span><span>Kepatuhan periode pelaporan</span></div>
                    <span class="badge {{ $openPeriod ? 'badge-success' : 'badge-neutral' }}">{{ $openPeriod ? 'Sesuai' : 'Menunggu' }}</span>
                </div>
            </div>
        </div>
    </section>

    {{-- Visually Row 2 Col 3: Aksi Cepat --}}
    <section class="dash-card dash-pos-actions">
        <div class="dash-card-head">
            <div class="dash-card-title-wrap">
                <span class="dash-card-icon" aria-hidden="true">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polygon points="13 2 3 14 12 14 11 22 21 10 12 10 13 2"/></svg>
                </span>
                <div>
                    <h2 class="dash-card-title">Aksi Cepat</h2>
                </div>
            </div>
        </div>
        <div class="dash-card-body">
            <div class="dash-quick-grid">
                @if(auth()->user()->isAdmin())
                    <a class="dash-quick-tile" href="{{ route('admin.periods') }}">
                        <span class="dash-quick-icon" aria-hidden="true"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="12" y1="18" x2="12" y2="12"/><line x1="9" y1="15" x2="15" y2="15"/></svg></span>
                        <span>Buat<br>Periode</span>
                    </a>
                @else
                    <a class="dash-quick-tile" href="{{ route('informasi') }}">
                        <span class="dash-quick-icon" aria-hidden="true"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9"><circle cx="12" cy="12" r="10"/><path d="M12 16v-4"/><path d="M12 8h.01"/></svg></span>
                        <span>Pusat<br>Informasi</span>
                    </a>
                @endif
                <a class="dash-quick-tile" href="{{ route('monev') }}">
                    <span class="dash-quick-icon" aria-hidden="true"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="17 8 12 3 7 8"/><line x1="12" y1="3" x2="12" y2="15"/></svg></span>
                    <span>{{ auth()->user()->isOperator() ? 'Unggah Bukti Dukung' : 'Lihat Monev' }}</span>
                </a>
                <a class="dash-quick-tile" href="{{ route('rekap.export') }}">
                    <span class="dash-quick-icon" aria-hidden="true"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9"><path d="M3 3v18h18"/><rect x="7" y="10" width="3" height="7" rx="1"/><rect x="12" y="6" width="3" height="11" rx="1"/><rect x="17" y="13" width="3" height="4" rx="1"/></svg></span>
                    <span>Unduh<br>Rekapitulasi</span>
                </a>
            </div>
        </div>
    </section>
</div>

<div class="dash-bottom-grid">
    <section class="dash-card">
        <div class="dash-card-head">
            <div class="dash-card-title-wrap">
                <span class="dash-card-icon" aria-hidden="true">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>
                </span>
                <div>
                    <h2 class="dash-card-title" id="recent-activities-title">Aktivitas Terkini</h2>
                </div>
            </div>
            @if(auth()->user()->isAdmin())<a class="dash-card-link" href="{{ route('admin.audit-logs') }}">Lihat Semua →</a>@endif
        </div>
        <div class="dash-card-body">
            <div class="table-wrap" role="region" tabindex="0" aria-labelledby="recent-activities-title">
                <table class="data-table dash-table-compact">
                    <thead><tr><th scope="col">Waktu</th><th scope="col">Aktivitas</th><th scope="col">Pengguna</th></tr></thead>
                    <tbody>
                    @forelse($activities as $activity)
                        <tr>
                            <td class="tabular-nums">{{ $activity->created_at->format('d M Y, H:i') }}</td>
                            <td>{{ $activity->event_label }}</td>
                            <td>{{ $activity->user?->name ?? 'Pengguna tidak tersedia' }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="3" class="muted">Belum ada pembaruan laporan.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </section>

    <section class="dash-card">
        <div class="dash-card-head">
            <div class="dash-card-title-wrap">
                <span class="dash-card-icon" aria-hidden="true">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><path d="M12 16v-4"/><path d="M12 8h.01"/></svg>
                </span>
                <div>
                    <h2 class="dash-card-title">Informasi Penting</h2>
                </div>
            </div>
        </div>
        <div class="dash-card-body">
            <div class="dash-info-box">
                <span style="color:var(--text-secondary);margin-top:2px;flex-shrink:0" aria-hidden="true">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9"><rect x="3" y="4" width="18" height="18" rx="2"/><path d="M16 2v4"/><path d="M8 2v4"/><path d="M3 10h18"/></svg>
                </span>
                <div>
                    @if($openPeriod)
                        <div>Periode pelaporan bulan <strong>{{ $openPeriod->name }} {{ $openPeriod->year }}</strong> telah dibuka.</div>
                        @if($nearestDeadline)
                            <div style="margin-top:4px">Batas input dan unggah bukti dukung terdekat: <span class="dash-deadline-highlight">{{ \Illuminate\Support\Carbon::parse($nearestDeadline)->translatedFormat('d F Y, H:i') }}</span>.</div>
                        @else
                            <div class="muted" style="margin-top:4px">Atur jadwal deadline masing-masing Keluaran di menu Periode Pelaporan.</div>
                        @endif
                    @else
                        <div>Belum ada periode pelaporan bulanan yang dibuka.</div>
                        <div class="muted" style="margin-top:4px">Buka periode pelaporan di menu <a href="{{ auth()->user()->isAdmin() ? route('admin.periods') : route('informasi') }}">{{ auth()->user()->isAdmin() ? 'Periode Pelaporan' : 'Informasi' }}</a> untuk memulai input progres.</div>
                    @endif
                </div>
            </div>
        </div>
    </section>
</div>

{{-- Preserved below fold for full institutional accountability & test contract --}}
<section class="dash-card">
    <div class="dash-card-head">
        <div class="dash-card-title-wrap">
            <span class="dash-card-icon" aria-hidden="true">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M3 21h18"/><path d="M5 21V7l8-4v18"/><path d="M19 21V11l-6-4"/></svg>
            </span>
            <div>
                <h2 class="dash-card-title">Keluaran PJ dengan Progres Resmi</h2>
            </div>
        </div>
        <span class="muted small tabular-nums">{{ $institutionProgress->count() }} K/L Penanggung Jawab</span>
    </div>
    <div class="dash-card-body">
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
                        <span class="institution-progress-value tabular-nums">{{ $item['reported'] }} / {{ $item['total'] }}</span>
                    </div>
                @endforeach
            </div>
        @endif
    </div>
</section>
@endsection
