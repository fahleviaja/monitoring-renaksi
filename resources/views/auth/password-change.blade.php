<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Ganti Kata Sandi — Sistem Monitoring Renaksi</title>
    <link rel="icon" type="image/png" sizes="32x32" href="{{ asset('favicon-32x32.png') }}">
    <link rel="icon" type="image/png" href="{{ asset('favicon.png') }}">
    <link rel="shortcut icon" href="{{ asset('favicon.ico') }}">
    <link rel="apple-touch-icon" sizes="180x180" href="{{ asset('apple-touch-icon.png') }}">
    <link rel="stylesheet" href="{{ asset('assets/css/main.css') }}">
</head>
<body>
<main class="auth-shell">
    <section class="auth-card" aria-labelledby="change-pwd-heading">
        <header class="auth-head">
            <div class="auth-logo">
                <img src="{{ asset('assets/img/logo-kemenko-garuda.png') }}" alt="" width="50" height="50">
            </div>
            <div class="auth-ministry">Kementerian Koordinator Bidang Perekonomian</div>
            <h1 id="change-pwd-heading">Ganti Kata Sandi</h1>
            <p>Perbarui kata sandi akun Anda secara berkala untuk menjaga keamanan.</p>
        </header>
        <div class="auth-body stack">
            @if($errors->any())
                <div class="alert alert-error" role="alert">{{ $errors->first() }}</div>
            @endif
            <form method="POST" action="{{ route('password.change.update') }}" class="stack">
                @csrf
                <div class="form-group">
                    <label class="form-label" for="current_password">Kata sandi saat ini</label>
                    <input class="form-control" id="current_password" name="current_password" type="password" autocomplete="current-password" required>
                </div>
                <div class="form-group">
                    <label class="form-label" for="password">Kata sandi baru (minimal 12 karakter)</label>
                    <input class="form-control" id="password" name="password" type="password" minlength="12" autocomplete="new-password" required>
                </div>
                <div class="form-group">
                    <label class="form-label" for="password_confirmation">Ulangi kata sandi baru</label>
                    <input class="form-control" id="password_confirmation" name="password_confirmation" type="password" minlength="12" autocomplete="new-password" required>
                </div>
                <button class="btn btn-primary btn-lg w-full" type="submit">Simpan kata sandi baru</button>
            </form>
            <div><a class="small" href="{{ route('dashboard') }}">← Kembali ke Dashboard</a></div>
        </div>
    </section>
</main>
</body>
</html>
