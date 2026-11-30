<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Sistem Monitoring Renaksi') — Perpres 41/2026</title>
    <link rel="stylesheet" href="{{ asset('assets/css/main.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/css/layout.css') }}">
    <style>
        .content-stack{display:grid;gap:18px}.section-title{font-size:16px;font-weight:700;margin-bottom:12px}
        .table-wrap{overflow:auto}.data-table{width:100%;border-collapse:collapse;font-size:13px}
        .data-table th,.data-table td{padding:10px 12px;border-bottom:1px solid var(--border);text-align:left;vertical-align:top}
        .data-table th{color:var(--text-secondary);font-size:11px;text-transform:uppercase;letter-spacing:.04em}
        .data-table tr:last-child td{border-bottom:0}.kpi-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(150px,1fr));gap:14px}
        .kpi-card{padding:18px}.kpi-label{font-size:12px;color:var(--text-secondary)}.kpi-value{font-size:26px;font-weight:700;margin-top:8px}
        .row{display:flex;align-items:center;gap:10px;flex-wrap:wrap}.spread{justify-content:space-between}
        .grid-2{display:grid;grid-template-columns:repeat(auto-fit,minmax(280px,1fr));gap:18px}
        .progress-wrap{height:8px}.progress-bar{min-height:8px}.muted{color:var(--text-secondary)}.small{font-size:12px}
        .notice{padding:12px 14px;background:var(--light-blue);border-radius:var(--radius-md);color:var(--primary-blue);font-size:13px}
        .notice-warning{background:var(--warning-bg);color:#854d0e}.notice-success{background:var(--success-bg);color:#166534}
        .form-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));gap:14px}
        .stack{display:grid;gap:12px}.tree-level{margin:12px 0 0 12px;padding-left:14px;border-left:2px solid var(--border)}
        .tree-toggle{padding:12px 0;cursor:pointer;font-weight:600}.tree-content{padding-bottom:10px}
        .badge-pending{background:#fef3c7;color:#92400e}.badge-rejected{background:#fee2e2;color:#991b1b}
        .alert{padding:12px 14px;border-radius:var(--radius-md);background:var(--success-bg);color:#166534}
        .alert-error{background:var(--danger-bg);color:#991b1b}.form-errors{color:#b91c1c;font-size:12px}
        .chart-grid{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:16px}
        .vbar-chart{height:180px;display:flex;align-items:flex-end;justify-content:space-around;gap:8px;padding:12px 4px 0}
        .vbar-item{height:100%;display:flex;flex:1;min-width:0;flex-direction:column;justify-content:flex-end;align-items:center;gap:5px}
        .vbar-value{font-size:10px;color:var(--text-secondary)}.vbar{width:min(28px,70%);min-height:2px;border-radius:5px 5px 0 0;background:linear-gradient(180deg,var(--accent-blue),var(--primary-blue))}
        .vbar-label{font-size:10px;color:var(--text-secondary);text-align:center;max-width:90px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}
        .donut{width:150px;height:150px;margin:12px auto;border-radius:50%;display:grid;place-items:center;position:relative}
        .donut::after{content:'';position:absolute;inset:23px;border-radius:50%;background:#fff}
        .donut-center{z-index:1;text-align:center}.donut-center strong{display:block;font-size:22px}
        .legend{display:grid;gap:7px;font-size:12px}.legend span::before{content:'';display:inline-block;width:8px;height:8px;border-radius:50%;margin-right:7px;background:var(--legend)}
        .detail-tabs{display:flex;gap:6px;border-bottom:1px solid var(--border);margin:18px 0}
        .detail-tab-btn{padding:10px 14px;color:var(--text-secondary);border-bottom:2px solid transparent;font-size:13px;font-weight:600}
        .detail-tab-btn.active{color:var(--primary-blue);border-bottom-color:var(--accent-blue)}
        .detail-tab-content{display:none}.detail-tab-content.active{display:block}
        .auth-shell{min-height:100vh;display:grid;place-items:center;padding:20px;background:linear-gradient(135deg,#0D2B4B 0%,#1D4E89 55%,#2563AB 100%)}
        .auth-card{width:min(440px,100%);background:#fff;border-radius:20px;overflow:hidden;box-shadow:0 20px 60px rgba(0,0,0,.3)}
        .auth-head{padding:32px;text-align:center;color:#fff;background:linear-gradient(135deg,#12345A,#1D4E89)}
        .auth-logo{width:58px;height:58px;margin:0 auto 12px;border-radius:14px;background:rgba(255,255,255,.15);display:grid;place-items:center;font-size:22px;font-weight:800}
        .auth-body{padding:28px 32px 32px}.auth-body .stack{gap:16px}
        @media(max-width:1000px){.chart-grid{grid-template-columns:1fr 1fr}.chart-grid .chart-card:last-child{grid-column:span 2}}
        @media(max-width:768px){.auth-body{padding:22px}.data-table{min-width:650px}.chart-grid{grid-template-columns:1fr}.chart-grid .chart-card:last-child{grid-column:auto}.detail-tabs{overflow:auto}.detail-tab-btn{white-space:nowrap}}
    </style>
    @stack('styles')
</head>
<body>
<div class="app-shell">
    <aside class="sidebar">
        <div class="sidebar-brand">
            <div class="sidebar-logo"><span class="sidebar-logo-placeholder">E</span></div>
            <div class="sidebar-brand-text">
                <div class="sidebar-brand-name">KEMENKO PEREKONOMIAN</div>
                <div class="sidebar-brand-sub">Sistem Monitoring Renaksi</div>
            </div>
        </div>
        <nav class="sidebar-nav">
            <div class="sidebar-section-label">MENU UTAMA</div>
            <a class="sidebar-nav-item {{ request()->routeIs('dashboard') ? 'active' : '' }}" href="{{ route('dashboard') }}"><span class="nav-icon">▦</span><span class="nav-label">Dashboard</span></a>
            <a class="sidebar-nav-item {{ request()->routeIs('informasi') ? 'active' : '' }}" href="{{ route('informasi') }}"><span class="nav-icon">ⓘ</span><span class="nav-label">Informasi</span></a>
            <a class="sidebar-nav-item {{ request()->routeIs('monev','outputs.*') ? 'active' : '' }}" href="{{ route('monev') }}"><span class="nav-icon">☷</span><span class="nav-label">Monitoring & Evaluasi</span></a>
            <a class="sidebar-nav-item {{ request()->routeIs('rekap') ? 'active' : '' }}" href="{{ route('rekap') }}"><span class="nav-icon">▤</span><span class="nav-label">Rekapitulasi</span></a>
            <a class="sidebar-nav-item {{ request()->routeIs('password.change') ? 'active' : '' }}" href="{{ route('password.change') }}"><span class="nav-icon">♧</span><span class="nav-label">Ubah kata sandi</span></a>
            @if(auth()->user()->isAdmin())
                <div class="sidebar-section-label">ADMINISTRASI</div>
                <a class="sidebar-nav-item {{ request()->routeIs('admin.periods') ? 'active' : '' }}" href="{{ route('admin.periods') }}"><span class="nav-icon">◷</span><span class="nav-label">Periode Pelaporan</span></a>
                <a class="sidebar-nav-item {{ request()->routeIs('admin.users') ? 'active' : '' }}" href="{{ route('admin.users') }}"><span class="nav-icon">♙</span><span class="nav-label">Pengguna</span></a>
            @endif
        </nav>
        <div class="sidebar-footer">
            <div class="sidebar-user">
                <div class="sidebar-avatar">{{ mb_substr(auth()->user()->name, 0, 1) }}</div>
                <div class="sidebar-user-info">
                    <div class="sidebar-user-name">{{ auth()->user()->name }}</div>
                    <div class="sidebar-user-role">{{ auth()->user()->isAdmin() ? 'Administrator Kemenko' : (auth()->user()->institution?->name ?? 'Pengguna') }}</div>
                </div>
            </div>
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button class="sidebar-logout" type="submit"><span>⇥</span> Keluar Sistem</button>
            </form>
        </div>
    </aside>
    <div class="sidebar-overlay" onclick="document.querySelector('.sidebar').classList.remove('mobile-open');this.classList.remove('visible')"></div>
    <header class="topbar">
        <button class="mobile-menu-toggle" type="button" onclick="document.querySelector('.sidebar').classList.toggle('mobile-open');document.querySelector('.sidebar-overlay').classList.toggle('visible')">☰</button>
        <div class="topbar-left">
            <div class="topbar-title">@yield('heading', 'Sistem Monitoring Rencana Aksi')</div>
            <div class="topbar-breadcrumb">Perpres 41 Tahun 2026 · Penguatan Logistik Nasional</div>
        </div>
        <div class="topbar-right">
            <div class="topbar-profile"><span class="topbar-avatar">{{ mb_substr(auth()->user()->name, 0, 1) }}</span><span class="topbar-user-name">{{ auth()->user()->name }}</span></div>
        </div>
    </header>
    <main class="main-content">
        @if(session('status'))<div class="alert" role="status">{{ session('status') }}</div>@endif
        @if($errors->any())
            <div class="alert alert-error" role="alert">
                <strong>Periksa kembali data yang dimasukkan.</strong>
                <ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
            </div>
        @endif
        @yield('content')
    </main>
</div>
@stack('scripts')
</body>
</html>
