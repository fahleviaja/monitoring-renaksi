<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Atur Kata Sandi — Sistem Monitoring Renaksi</title>
    <link rel="stylesheet" href="{{ asset('assets/css/main.css') }}">
</head>
<body>
<div class="auth-shell">
    <section class="auth-card">
        <header class="auth-head"><div class="auth-logo">E</div><strong>Atur kata sandi baru</strong></header>
        <div class="auth-body stack">
            @if($errors->any())<div class="alert alert-error" role="alert">{{ $errors->first() }}</div>@endif
            <form method="POST" action="{{ route('password.update') }}" class="stack">
                @csrf
                <input type="hidden" name="token" value="{{ $token }}">
                <div class="form-group">
                    <label class="form-label" for="email">Email akun</label>
                    <input class="form-control" id="email" name="email" type="email" value="{{ old('email', $email) }}" autocomplete="username" required>
                </div>
                <div class="form-group">
                    <label class="form-label" for="password">Kata sandi baru (minimal 12 karakter)</label>
                    <input class="form-control" id="password" name="password" type="password" minlength="12" autocomplete="new-password" required>
                </div>
                <div class="form-group">
                    <label class="form-label" for="password_confirmation">Ulangi kata sandi baru</label>
                    <input class="form-control" id="password_confirmation" name="password_confirmation" type="password" minlength="12" autocomplete="new-password" required>
                </div>
                <button class="btn btn-primary" type="submit">Simpan kata sandi</button>
            </form>
        </div>
    </section>
</div>
</body>
</html>
