<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Login — Sistem Monitoring Rencana Aksi Perpres 41 Tahun 2026</title>
    <link rel="stylesheet" href="{{ asset('assets/css/main.css') }}">
    <style>
        body{min-height:100vh}.auth-shell{min-height:100vh;display:grid;place-items:center;padding:20px;background:linear-gradient(135deg,#0D2B4B 0%,#1D4E89 50%,#2563AB 100%)}
        .login-container{width:100%;max-width:440px}.login-card{background:#fff;border-radius:20px;box-shadow:0 20px 60px rgba(0,0,0,.3);overflow:hidden}
        .login-header{padding:32px;text-align:center;color:#fff;background:linear-gradient(135deg,#12345A,#1D4E89)}
        .login-logo-circle{width:60px;height:60px;margin:0 auto 14px;border-radius:14px;background:rgba(255,255,255,.15);display:grid;place-items:center;font-size:25px;font-weight:800}
        .login-ministry{font-size:13px;font-weight:700}.login-ministry-sub{font-size:11px;opacity:.7}.login-system-title{font-size:16px;font-weight:700;margin-top:15px}
        .login-system-sub{font-size:12px;opacity:.7;margin-top:5px}.login-form-wrap{padding:26px 32px 32px}.login-form-title{font-size:16px;font-weight:700;margin-bottom:18px}
        .login-form-wrap .stack{display:grid;gap:14px}.login-form-wrap label{font-size:13px;font-weight:600}.login-form-wrap input{margin-top:6px}
        .login-error{padding:10px 12px;background:#fee2e2;color:#991b1b;border-radius:8px;font-size:13px;margin-bottom:14px}
        .login-note{padding:12px;background:#e9f2fb;border-radius:8px;color:#1d4e89;font-size:12px;margin-top:16px}
        @media(max-width:480px){.login-form-wrap{padding:22px}}
    </style>
</head>
<body>
<div class="auth-shell">
    <div class="login-container">
        <section class="login-card">
            <header class="login-header">
                <div class="login-logo-circle">E</div>
                <div class="login-ministry">KEMENTERIAN KOORDINATOR BIDANG PEREKONOMIAN</div>
                <div class="login-ministry-sub">REPUBLIK INDONESIA</div>
                <div class="login-system-title">Sistem Monitoring Rencana Aksi</div>
                <div class="login-system-sub">Peraturan Presiden Nomor 41 Tahun 2026</div>
            </header>
            <div class="login-form-wrap">
                <div class="login-form-title">Masuk ke sistem</div>
                @if(session('status'))
                    <div class="notice notice-success" role="status">{{ session('status') }}</div>
                @endif
                @if($errors->any())
                    <div class="login-error" role="alert">{{ $errors->first() }}</div>
                @endif
                <form method="POST" action="{{ route('login') }}" class="stack">
                    @csrf
                    <div>
                        <label for="email">Email</label>
                        <input id="email" name="email" class="form-control" type="email" autocomplete="username" value="{{ old('email') }}" required autofocus>
                    </div>
                    <div>
                        <label for="password">Kata sandi</label>
                        <input id="password" name="password" class="form-control" type="password" autocomplete="current-password" required>
                    </div>
                    <label class="row small" style="font-weight:400"><input type="checkbox" name="remember" value="1"> Ingat saya</label>
                    <button class="btn btn-primary btn-lg" type="submit">Masuk</button>
                </form>
                <p class="small" style="margin-top:14px"><a href="{{ route('password.request') }}">Lupa kata sandi?</a></p>
                <div class="login-note">Akun dikelola oleh administrator. Tidak tersedia pendaftaran mandiri. Hubungi administrator Kemenko Perekonomian jika membutuhkan akses.</div>
            </div>
        </section>
    </div>
</div>
</body>
</html>
