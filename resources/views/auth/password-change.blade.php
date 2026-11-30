<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Ganti Kata Sandi — Sistem Monitoring Renaksi</title>
    <link rel="stylesheet" href="{{ asset('assets/css/main.css') }}">
</head>
<body>
<div class="auth-shell">
    <section class="auth-card">
        <header class="auth-head">
            <div class="auth-logo">E</div>
            <strong>Ganti kata sandi</strong>
            <p>Perbarui kata sandi akun Anda.</p>
        </header>
        <div class="auth-body">
            @if($errors->any())
                <div class="alert alert-error" role="alert">{{ $errors->first() }}</div>
            @endif
            <form method="POST" action="{{ route('password.change.update') }}" class="stack">
                @csrf
                <div class="form-group">
                    <label class="form-label" for="current_password">Password saat ini</label>
                    <input class="form-control" id="current_password" name="current_password" type="password" autocomplete="current-password" required>
                </div>
                <div class="form-group">
                    <label class="form-label" for="password">Password baru (minimal 12 karakter)</label>
                    <input class="form-control" id="password" name="password" type="password" minlength="12" autocomplete="new-password" required>
                </div>
                <div class="form-group">
                    <label class="form-label" for="password_confirmation">Ulangi password baru</label>
                    <input class="form-control" id="password_confirmation" name="password_confirmation" type="password" minlength="12" autocomplete="new-password" required>
                </div>
                <button class="btn btn-primary" type="submit">Simpan password baru</button>
            </form>
        </div>
    </section>
</div>
</body>
</html>
