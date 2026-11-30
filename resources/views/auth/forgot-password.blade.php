<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Lupa Kata Sandi — Sistem Monitoring Renaksi</title>
    <link rel="icon" type="image/png" sizes="32x32" href="{{ asset('favicon-32x32.png') }}">
    <link rel="icon" type="image/png" href="{{ asset('favicon.png') }}">
    <link rel="shortcut icon" href="{{ asset('favicon.ico') }}">
    <link rel="apple-touch-icon" sizes="180x180" href="{{ asset('apple-touch-icon.png') }}">
    <link rel="stylesheet" href="{{ asset('assets/css/main.css') }}">
</head>
<body>
<main class="auth-shell">
    <section class="auth-card" aria-labelledby="forgot-heading">
        <header class="auth-head">
            <div class="auth-logo">
                <img src="{{ asset('assets/img/logo-kemenko-garuda.png') }}" alt="" width="50" height="50">
            </div>
            <div class="auth-ministry">Kementerian Koordinator Bidang Perekonomian</div>
            <h1 id="forgot-heading">Reset Kata Sandi</h1>
            <p>Masukkan alamat email akun yang terdaftar untuk meminta tautan pemulihan.</p>
        </header>
        <div class="auth-body stack">
            @if(session('status'))<div class="alert" role="status">{{ session('status') }}</div>@endif
            @if($errors->any())<div class="alert alert-error" role="alert">{{ $errors->first() }}</div>@endif
            <form method="POST" action="{{ route('password.email') }}" class="stack">
                @csrf
                <div class="form-group">
                    <label class="form-label" for="email">Email akun</label>
                    <input class="form-control" id="email" name="email" type="email" value="{{ old('email') }}" autocomplete="username" autocorrect="off" autocapitalize="none" spellcheck="false" required autofocus>
                </div>
                <button class="btn btn-primary btn-lg w-full" type="submit">Kirim tautan reset</button>
            </form>
            <div class="row spread">
                <a class="small" href="{{ route('login') }}">← Kembali ke halaman login</a>
            </div>
        </div>
    </section>
</main>
</body>
</html>
