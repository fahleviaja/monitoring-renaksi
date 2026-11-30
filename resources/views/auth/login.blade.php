<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Masuk — Sistem Monitoring Rencana Aksi Perpres 41 Tahun 2026</title>
    <link rel="icon" type="image/png" sizes="32x32" href="{{ asset('favicon-32x32.png') }}">
    <link rel="icon" type="image/png" href="{{ asset('favicon.png') }}">
    <link rel="shortcut icon" href="{{ asset('favicon.ico') }}">
    <link rel="apple-touch-icon" sizes="180x180" href="{{ asset('apple-touch-icon.png') }}">
    <link rel="stylesheet" href="{{ asset('assets/css/main.css') }}">
</head>
<body>
<main class="login-split-shell">
    <section class="login-brand-panel" aria-label="Identitas Sistem">
        <img class="login-brand-bldg" src="{{ asset('assets/img/login-building-bg.svg') }}" alt="">
        <svg class="login-brand-wave-bottom" viewBox="0 0 600 110" preserveAspectRatio="none" fill="none" aria-hidden="true">
            <path d="M0 30 C160 85, 340 85, 600 100 L600 110 L0 110 Z" fill="#1D4ED8" fill-opacity="0.4"/>
            <path d="M0 54 C170 98, 350 94, 600 106 L600 110 L0 110 Z" fill="#F59E0B"/>
            <path d="M0 78 C150 102, 340 104, 600 110 L0 110 Z" fill="#071B36"/>
        </svg>
        <svg class="login-brand-curve-right" viewBox="0 0 84 900" preserveAspectRatio="none" fill="none" aria-hidden="true">
            <path d="M84 0 C32 140, 12 310, 48 480 C76 620, 42 780, 10 900 L84 900 Z" fill="#F5F8FC"/>
        </svg>

        <header class="login-brand-top">
            <img src="{{ asset('assets/img/logo-kemenko-garuda.png') }}" alt="" width="48" height="48">
            <span class="login-brand-divider" aria-hidden="true"></span>
            <div class="login-brand-ministry">
                KEMENTERIAN KOORDINATOR<br>BIDANG PEREKONOMIAN
                <span>REPUBLIK INDONESIA</span>
            </div>
        </header>

        <div class="login-brand-hero">
            <h1>Sistem Monitoring<br>Rencana Aksi</h1>
            <p>Peraturan Presiden Nomor 41 Tahun 2026<br>Penguatan Logistik Nasional</p>
            <div class="login-brand-accent" aria-hidden="true"></div>
        </div>

        <div class="login-orbit-stage" aria-hidden="true">
            <div class="login-orbit-pedestal"></div>
            <div class="login-orbit-ring">
                <span class="login-orbit-dot tl"></span>
                <span class="login-orbit-dot tr"></span>
                <div class="login-orbit-node top">
                    <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9"><rect x="1" y="3" width="15" height="13"/><polygon points="16 8 20 8 23 11 23 16 16 16 16 8"/><circle cx="5.5" cy="18.5" r="2.5"/><circle cx="18.5" cy="18.5" r="2.5"/></svg>
                </div>
                <div class="login-orbit-node left">
                    <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9"><path d="M3 21V9l9-6 9 6v12"/><path d="M9 21v-6h6v6"/></svg>
                </div>
                <div class="login-orbit-node right">
                    <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9"><rect x="4" y="3" width="16" height="18" rx="2"/><path d="M8 7h8"/><path d="M8 11h8"/><path d="M8 15h5"/></svg>
                </div>
                <img class="login-orbit-shield" src="{{ asset('favicon.png') }}" alt="" width="120" height="120">
            </div>
        </div>
    </section>

    <section class="login-form-panel" aria-labelledby="login-heading">
        <div class="login-form-card stack">
            <div>
                <img class="login-card-emblem" src="{{ asset('favicon.png') }}" alt="" width="58" height="58">
                <h2 class="login-card-title" id="login-heading">Masuk ke Sistem</h2>
                <p class="login-card-sub">Pantau pelaksanaan Rencana Aksi<br>Penguatan Logistik Nasional secara terpusat.</p>
            </div>

            @if(session('status'))
                <div class="alert" style="margin-bottom:0" role="status">{{ session('status') }}</div>
            @endif
            @if($errors->any())
                <div class="alert alert-error" style="margin-bottom:0" role="alert">{{ $errors->first() }}</div>
            @endif

            <form method="POST" action="{{ route('login') }}" class="stack">
                @csrf
                <div class="form-group">
                    <label class="form-label" for="email">Email / ID login</label>
                    <div class="login-input-wrap">
                        <span class="login-input-icon" aria-hidden="true">
                            <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
                        </span>
                        <input id="email" name="email" class="form-control" type="email" autocomplete="username" autocorrect="off" autocapitalize="none" spellcheck="false" placeholder="Masukkan email atau ID login" value="{{ old('email') }}" required autofocus>
                    </div>
                </div>
                <div class="form-group">
                    <label class="form-label" for="password">Kata sandi</label>
                    <div class="login-input-wrap has-toggle">
                        <span class="login-input-icon" aria-hidden="true">
                            <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="11" width="18" height="11" rx="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
                        </span>
                        <input id="password" name="password" class="form-control" type="password" autocomplete="current-password" placeholder="Masukkan kata sandi" required>
                        <button type="button" class="password-toggle" id="toggle-login-password" aria-pressed="false" aria-label="Tampilkan kata sandi">
                            <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
                        </button>
                    </div>
                </div>
                <div class="row spread">
                    <label class="row small" style="cursor:pointer;gap:8px;color:var(--text-secondary)"><input type="checkbox" name="remember" value="1"> Ingat saya</label>
                    <a class="small" style="font-weight:600" href="{{ route('password.request') }}">Lupa kata sandi?</a>
                </div>
                <button class="btn login-submit-btn" type="submit">Masuk ke Aplikasi →</button>
            </form>

            <div class="login-info-note">
                <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="#1D4ED8" stroke-width="2" aria-hidden="true" style="flex-shrink:0;margin-top:1px"><circle cx="12" cy="12" r="10"/><path d="M12 16v-4"/><path d="M12 8h.01"/></svg>
                <span>Akun dikelola oleh administrator Kemenko Perekonomian. Tidak tersedia pendaftaran mandiri.</span>
            </div>
        </div>
    </section>
</main>
<script>
    const pwdInput = document.getElementById('password');
    const pwdToggle = document.getElementById('toggle-login-password');
    if (pwdInput && pwdToggle) {
        pwdToggle.addEventListener('click', () => {
            const show = pwdInput.type === 'password';
            pwdInput.type = show ? 'text' : 'password';
            pwdToggle.setAttribute('aria-pressed', show ? 'true' : 'false');
            pwdToggle.setAttribute('aria-label', show ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi');
        });
    }
</script>
</body>
</html>
