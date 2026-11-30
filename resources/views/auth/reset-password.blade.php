<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Atur Kata Sandi — Sistem Monitoring Renaksi</title>
    <link rel="icon" type="image/png" sizes="32x32" href="{{ asset('favicon-32x32.png') }}">
    <link rel="icon" type="image/png" href="{{ asset('favicon.png') }}">
    <link rel="shortcut icon" href="{{ asset('favicon.ico') }}">
    <link rel="apple-touch-icon" sizes="180x180" href="{{ asset('apple-touch-icon.png') }}">
    <link rel="stylesheet" href="{{ asset('assets/css/main.css') }}">
</head>
<body>
<main class="auth-shell">
    <section class="auth-card" aria-labelledby="reset-heading">
        <header class="auth-head">
            <div class="auth-logo">
                <img src="{{ asset('assets/img/logo-kemenko-garuda.png') }}" alt="" width="50" height="50">
            </div>
            <div class="auth-ministry">Kementerian Koordinator Bidang Perekonomian</div>
            <h1 id="reset-heading">Atur Kata Sandi Baru</h1>
            <p>Buat kata sandi baru minimal 12 karakter untuk mengakses akun Anda.</p>
        </header>
        <div class="auth-body stack">
            @if($errors->any())<div class="alert alert-error" role="alert">{{ $errors->first() }}</div>@endif
            <form method="POST" action="{{ route('password.update') }}" class="stack">
                @csrf
                <input type="hidden" name="token" value="{{ $token }}">
                <div class="form-group">
                    <label class="form-label" for="email">Email akun</label>
                    <input class="form-control" id="email" name="email" type="email" value="{{ old('email', $email) }}" autocomplete="username" autocorrect="off" autocapitalize="none" spellcheck="false" required>
                </div>
                <div class="form-group">
                    <label class="form-label" for="password">Kata sandi baru (minimal 12 karakter)</label>
                    <input class="form-control" id="password" name="password" type="password" minlength="12" autocomplete="new-password" required>
                </div>
                <div class="form-group">
                    <label class="form-label" for="password_confirmation">Ulangi kata sandi baru</label>
                    <input class="form-control" id="password_confirmation" name="password_confirmation" type="password" minlength="12" autocomplete="new-password" required>
                </div>
                <button class="btn btn-primary btn-lg w-full" type="submit">Simpan kata sandi</button>
            </form>
            <div><a class="small" href="{{ route('login') }}">← Kembali ke halaman login</a></div>
        </div>
    </section>
</main>
</body>
</html>
