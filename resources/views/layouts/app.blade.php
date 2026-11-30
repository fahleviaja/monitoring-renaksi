<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Sistem Monitoring Renaksi') — Perpres 41/2026</title>
    <link rel="icon" type="image/png" sizes="32x32" href="{{ asset('favicon-32x32.png') }}">
    <link rel="icon" type="image/png" href="{{ asset('favicon.png') }}">
    <link rel="shortcut icon" href="{{ asset('favicon.ico') }}">
    <link rel="apple-touch-icon" sizes="180x180" href="{{ asset('apple-touch-icon.png') }}">
    <link rel="stylesheet" href="{{ asset('assets/css/main.css') }}?v={{ filemtime(public_path('assets/css/main.css')) }}">
    <link rel="stylesheet" href="{{ asset('assets/css/layout.css') }}?v={{ filemtime(public_path('assets/css/layout.css')) }}">
    <style>
        .notif-wrap,.profile-wrap{position:relative}
        .notif-btn{position:relative;display:inline-flex;align-items:center;justify-content:center;width:36px;height:36px;border:1px solid var(--border);border-radius:10px;background:var(--surface);color:var(--text-secondary)}
        .notif-btn:hover{border-color:var(--accent-blue);color:var(--text-primary);background:var(--bg)}
        .notif-badge-dot{position:absolute;top:6px;right:7px;width:8px;height:8px;border-radius:50%;background:#F59E0B;border:1.5px solid #fff}
        .notif-panel,.profile-panel{display:none;position:absolute;right:0;top:calc(100% + 8px);background:var(--surface);border:1px solid var(--border);border-radius:12px;box-shadow:var(--shadow-lg);z-index:250;overflow:hidden}
        .notif-panel{width:min(360px,88vw)}
        .profile-panel{width:230px}
        .notif-panel.open,.profile-panel.open{display:block}
        .notif-head{padding:11px 14px;border-bottom:1px solid var(--border);font-weight:700;font-size:13px;background:#F8FAFC}
        .notif-panel .notif-item{display:block;padding:11px 14px;border-bottom:1px solid var(--border);font-size:12px;color:var(--text-primary);text-decoration:none}
        .notif-panel .notif-item:hover,.profile-panel-item:hover{background:var(--light-blue)}
        .notif-panel .notif-item:last-child{border-bottom:0}
        .profile-panel-head{padding:11px 14px;border-bottom:1px solid var(--border);background:#F8FAFC}
        .profile-panel-item{display:flex;align-items:center;gap:8px;width:100%;padding:10px 14px;font-size:13px;color:var(--text-primary);text-align:left;border:none;background:none}
        .profile-panel-item.danger{color:var(--danger);border-top:1px solid var(--border)}
    </style>
    @stack('styles')
</head>
<body>
<a href="#main-content" class="skip-link visually-hidden">Langsung ke konten utama</a>
<div class="app-shell">
    <aside class="sidebar" aria-label="Menu samping">
        <div class="sidebar-brand">
            <div class="sidebar-logo">
                <img src="{{ asset('assets/img/logo-kemenko-garuda.png') }}" alt="Logo Kemenko Perekonomian" width="54" height="54">
            </div>
            <div class="sidebar-brand-text">
                <div class="sidebar-brand-name">KEMENKO<br>PEREKONOMIAN</div>
                <div class="sidebar-brand-sub">Sistem Monitoring<br>Rencana Aksi</div>
            </div>
        </div>
        <nav class="sidebar-nav" aria-label="Navigasi utama">
            <a class="sidebar-nav-item {{ request()->routeIs('dashboard') ? 'active' : '' }}" href="{{ route('dashboard') }}" @if(request()->routeIs('dashboard')) aria-current="page" @endif>
                <span class="nav-icon" aria-hidden="true"><svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M3 10.5L12 3l9 7.5V20a1 1 0 0 1-1 1h-5v-6H9v6H4a1 1 0 0 1-1-1z"/></svg></span>
                <span class="nav-label">Dashboard</span>
            </a>
            <a class="sidebar-nav-item {{ request()->routeIs('informasi') ? 'active' : '' }}" href="{{ route('informasi') }}" @if(request()->routeIs('informasi')) aria-current="page" @endif>
                <span class="nav-icon" aria-hidden="true"><svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><path d="M12 16v-4"/><path d="M12 8h.01"/></svg></span>
                <span class="nav-label">Informasi</span>
            </a>
            <a class="sidebar-nav-item {{ request()->routeIs('monev','outputs.*') ? 'active' : '' }}" href="{{ route('monev') }}" @if(request()->routeIs('monev','outputs.*')) aria-current="page" @endif>
                <span class="nav-icon" aria-hidden="true"><svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M3 3v18h18"/><path d="M7 14v3"/><path d="M12 10v7"/><path d="M17 6v11"/></svg></span>
                <span class="nav-label">Monitoring &amp; Evaluasi</span>
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true" style="opacity:.65"><polyline points="6 9 12 15 18 9"/></svg>
            </a>
            <a class="sidebar-nav-item {{ request()->routeIs('rekap') ? 'active' : '' }}" href="{{ route('rekap') }}" @if(request()->routeIs('rekap')) aria-current="page" @endif>
                <span class="nav-icon" aria-hidden="true"><svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><ellipse cx="12" cy="5" rx="9" ry="3"/><path d="M3 5v14c0 1.66 4 3 9 3s9-1.34 9-3V5"/><path d="M3 12c0 1.66 4 3 9 3s9-1.34 9-3"/></svg></span>
                <span class="nav-label">Rekapitulasi</span>
            </a>
            @if(auth()->user()->isAdmin())
                <a class="sidebar-nav-item {{ request()->routeIs('admin.periods') ? 'active' : '' }}" href="{{ route('admin.periods') }}" @if(request()->routeIs('admin.periods')) aria-current="page" @endif>
                    <span class="nav-icon" aria-hidden="true"><svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="4" width="18" height="18" rx="2"/><path d="M16 2v4"/><path d="M8 2v4"/><path d="M3 10h18"/></svg></span>
                    <span class="nav-label">Periode Pelaporan</span>
                </a>
                <a class="sidebar-nav-item {{ request()->routeIs('admin.users') ? 'active' : '' }}" href="{{ route('admin.users') }}" @if(request()->routeIs('admin.users')) aria-current="page" @endif>
                    <span class="nav-icon" aria-hidden="true"><svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg></span>
                    <span class="nav-label">Pengguna</span>
                </a>
                <a class="sidebar-nav-item {{ request()->routeIs('admin.audit-logs') ? 'active' : '' }}" href="{{ route('admin.audit-logs') }}" @if(request()->routeIs('admin.audit-logs')) aria-current="page" @endif>
                    <span class="nav-icon" aria-hidden="true"><svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><path d="M14 2v6h6"/><path d="M16 13H8"/><path d="M16 17H8"/></svg></span>
                    <span class="nav-label">Jejak Audit</span>
                </a>
            @endif
        </nav>
        <svg class="sidebar-wave" viewBox="0 0 228 110" fill="none" aria-hidden="true">
            <path d="M0 40 C65 82, 145 78, 228 92 L228 110 L0 110 Z" fill="#1D4ED8" fill-opacity="0.35"/>
            <path d="M0 64 C72 95, 145 92, 228 102 L228 110 L0 110 Z" fill="#F59E0B" fill-opacity="0.88"/>
            <path d="M0 84 C65 100, 145 102, 228 110 L0 110 Z" fill="#071933"/>
        </svg>
    </aside>
    <div class="sidebar-overlay" id="sidebar-overlay"></div>
    <header class="topbar">
        <button class="mobile-menu-toggle" id="mobile-menu-toggle" type="button" aria-label="Buka menu navigasi">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><line x1="3" y1="6" x2="21" y2="6"/><line x1="3" y1="12" x2="21" y2="12"/><line x1="3" y1="18" x2="21" y2="18"/></svg>
        </button>
        <div class="topbar-left">
            <div class="topbar-title">@yield('heading', 'Sistem Monitoring Rencana Aksi')</div>
            <div class="topbar-breadcrumb">Perpres 41 Tahun 2026 · Penguatan Logistik Nasional</div>
        </div>
        <div class="topbar-right">
            <search>
                <form method="GET" action="{{ route('monev') }}" class="topbar-search">
                    <span class="topbar-search-icon" aria-hidden="true">
                        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
                    </span>
                    <input class="topbar-search-input" type="search" name="q" value="{{ request('q') }}" placeholder="Cari strategi, program, atau keluaran..." aria-label="Cari strategi, program, atau keluaran">
                </form>
            </search>
            <div class="notif-wrap">
                <button class="notif-btn" type="button" id="notif-toggle" aria-expanded="false" aria-controls="notif-panel" aria-label="Notifikasi">
                    <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"/><path d="M13.73 21a2 2 0 0 1-3.46 0"/></svg>
                    @if(!empty($topbarNotifications))
                        <span class="notif-badge-dot" aria-hidden="true"></span>
                    @endif
                </button>
                <div class="notif-panel" id="notif-panel" role="region" aria-label="Daftar Notifikasi">
                    <div class="notif-head">Notifikasi ({{ count($topbarNotifications ?? []) }})</div>
                    @forelse($topbarNotifications ?? [] as $notif)
                        <a class="notif-item" href="{{ $notif['url'] }}">
                            <strong>{{ $notif['title'] }}</strong>
                            <div class="muted small">{{ $notif['detail'] }}</div>
                        </a>
                    @empty
                        <div class="notif-item muted">Tidak ada pemberitahuan mendesak saat ini.</div>
                    @endforelse
                </div>
            </div>
            <div class="profile-wrap">
                <button class="topbar-profile" type="button" id="profile-toggle" aria-expanded="false" aria-controls="profile-panel">
                    <span class="topbar-avatar" aria-hidden="true">{{ mb_substr(auth()->user()->name, 0, 1) }}</span>
                    <span class="topbar-user-name">{{ auth()->user()->name }}</span>
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true" style="color:var(--text-muted)"><polyline points="6 9 12 15 18 9"/></svg>
                </button>
                <div class="profile-panel" id="profile-panel" role="region" aria-label="Menu Pengguna">
                    <div class="profile-panel-head">
                        <div style="font-weight:700;font-size:13px">{{ auth()->user()->name }}</div>
                        <div class="muted small">{{ auth()->user()->isAdmin() ? 'Administrator Kemenko' : (auth()->user()->isViewer() ? 'Pimpinan (Baca-saja)' : (auth()->user()->institution?->name ?? 'Pengguna')) }}</div>
                    </div>
                    <a class="profile-panel-item" href="{{ route('password.change') }}">
                        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><rect x="3" y="11" width="18" height="11" rx="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
                        <span>Ubah kata sandi</span>
                    </a>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button class="profile-panel-item danger" type="submit">
                            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/></svg>
                            <span>Keluar Sistem</span>
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </header>
    <main class="main-content" id="main-content" tabindex="-1">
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
<script>
    const sidebar = document.querySelector('.sidebar');
    const sidebarOverlay = document.getElementById('sidebar-overlay');
    const mobileMenuToggle = document.getElementById('mobile-menu-toggle');
    if (mobileMenuToggle && sidebar && sidebarOverlay) {
        mobileMenuToggle.addEventListener('click', () => {
            sidebar.classList.toggle('mobile-open');
            sidebarOverlay.classList.toggle('visible');
        });
        sidebarOverlay.addEventListener('click', () => {
            sidebar.classList.remove('mobile-open');
            sidebarOverlay.classList.remove('visible');
        });
    }

    const notifToggle = document.getElementById('notif-toggle');
    const notifPanel = document.getElementById('notif-panel');
    const profileToggle = document.getElementById('profile-toggle');
    const profilePanel = document.getElementById('profile-panel');

    function closeMenus() {
        if (notifPanel) { notifPanel.classList.remove('open'); notifToggle?.setAttribute('aria-expanded', 'false'); }
        if (profilePanel) { profilePanel.classList.remove('open'); profileToggle?.setAttribute('aria-expanded', 'false'); }
    }

    if (notifToggle && notifPanel) {
        notifToggle.addEventListener('click', (e) => {
            e.stopPropagation();
            const willOpen = !notifPanel.classList.contains('open');
            closeMenus();
            if (willOpen) {
                notifPanel.classList.add('open');
                notifToggle.setAttribute('aria-expanded', 'true');
            }
        });
    }

    if (profileToggle && profilePanel) {
        profileToggle.addEventListener('click', (e) => {
            e.stopPropagation();
            const willOpen = !profilePanel.classList.contains('open');
            closeMenus();
            if (willOpen) {
                profilePanel.classList.add('open');
                profileToggle.setAttribute('aria-expanded', 'true');
            }
        });
    }

    document.addEventListener('click', (e) => {
        if (!notifPanel?.contains(e.target) && !profilePanel?.contains(e.target)) {
            closeMenus();
        }
    });
</script>
@stack('scripts')
</body>
</html>
