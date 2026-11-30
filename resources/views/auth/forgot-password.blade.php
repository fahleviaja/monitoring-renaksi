<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Lupa Kata Sandi — Sistem Monitoring Renaksi</title>
    <link rel="stylesheet" href="{{ asset('assets/css/main.css') }}">
</head>
<body>
<div class="auth-shell">
    <section class="auth-card">
        <header class="auth-head"><div class="auth-logo">E</div><strong>Reset kata sandi</strong><p>Masukkan email akun untuk meminta tautan reset.</p></header>
        <div class="auth-body stack">
            @if(session('status'))<div class="alert" role="status">{{ session('status') }}</div>@endif
            @if($errors->any())<div class="alert alert-error" role="alert">{{ $errors->first() }}</div>@endif
            <form method="POST" action="{{ route('password.email') }}" class="stack">
                @csrf
                <div class="form-group">
                    <label class="form-label" for="email">Email akun</label>
                    <input class="form-control" id="email" name="email" type="email" value="{{ old('email') }}" autocomplete="username" required autofocus>
                </div>
                <button class="btn btn-primary" type="submit">Kirim tautan reset</button>
            </form>
            <a class="small" href="{{ route('login') }}">Kembali ke login</a>
        </div>
    </section>
</div>
</body>
</html>
