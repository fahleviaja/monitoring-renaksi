<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use App\Models\AuditEvent;
use App\Models\Institution;
use App\Models\User;
use App\Services\ResponsibleInstitutionAccountProvisioner;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('renaksi:create-admin {email}', function () {
    $email = $this->argument('email');
    if (! filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $this->error('Alamat email tidak valid.');

        return 1;
    }

    if (User::where('email', $email)->exists()) {
        $this->error('Email sudah terdaftar; perintah ini hanya membuat akun baru.');

        return 1;
    }

    $password = $this->secret('Kata sandi administrator (minimal 12 karakter)');
    if (strlen((string) $password) < 12 || $password !== $this->secret('Ulangi kata sandi')) {
        $this->error('Kata sandi tidak cocok atau kurang dari 12 karakter.');

        return 1;
    }

    $name = $this->ask('Nama administrator', 'Administrator Kemenko');
    User::create([
        'name' => $name,
        'email' => $email,
        'password' => $password,
        'role' => 'admin',
        'institution_id' => Institution::firstOrCreate([
            'name' => 'Kementerian Koordinator Bidang Perekonomian',
        ])->id,
        'is_active' => true,
    ]);

    $this->info('Administrator berhasil dibuat.');

    return 0;
})->purpose('Buat akun administrator pertama secara interaktif');

Artisan::command('renaksi:reset-admin-password {email=admin@kemenko.go.id}', function () {
    if (! $this->input->isInteractive()) {
        $this->error('Jalankan perintah ini langsung di terminal interaktif agar password tidak masuk ke argumen atau log.');

        return 1;
    }

    $email = strtolower(trim($this->argument('email')));
    $admin = User::query()->where('email', $email)->where('role', 'admin')->first();
    if (! $admin) {
        $this->error('Akun administrator dengan email tersebut tidak ditemukan. Tidak ada akun baru yang dibuat.');

        return 1;
    }

    $password = (string) $this->secret('Password baru administrator (minimal 12 karakter)');
    $confirmation = (string) $this->secret('Ulangi password baru');
    if (strlen($password) < 12 || ! hash_equals($password, $confirmation)) {
        $this->error('Password harus minimal 12 karakter dan kedua input harus sama. Akun tidak diubah.');

        return 1;
    }

    DB::transaction(function () use ($admin, $password): void {
        $admin = User::query()->lockForUpdate()->findOrFail($admin->id);
        if (! $admin->isAdmin()) {
            throw new \RuntimeException('Akun bukan administrator; reset dibatalkan.');
        }

        $before = ['must_change_password' => $admin->must_change_password];
        $admin->forceFill([
            'password' => $password,
            'must_change_password' => true,
            'remember_token' => Str::random(60),
        ])->save();
        AuditEvent::create([
            'user_id' => null,
            'event' => 'user.admin_password_reset',
            'subject_type' => User::class,
            'subject_id' => $admin->id,
            'before' => $before,
            'after' => ['must_change_password' => true],
        ]);
    });

    $this->info('Password administrator berhasil direset. Password baru wajib diganti saat login berikutnya.');

    return 0;
})->purpose('Reset password akun administrator yang sudah ada tanpa membuat akun baru');

Artisan::command('renaksi:sync-operator-accounts', function (ResponsibleInstitutionAccountProvisioner $provisioner) {
    if (! $this->input->isInteractive()) {
        $this->error('Jalankan sinkronisasi langsung di terminal interaktif; jangan alihkan output yang berisi kredensial.');

        return 1;
    }

    $result = $provisioner->sync();
    $this->info(count($result['created']).' akun operator baru dibuat.');
    $this->info($result['existing'].' akun operator tersedia; '.$result['login_ids_updated'].' ID login diseragamkan.');
    foreach ($result['credentials'] as $credential) {
        $this->line($credential['institution'].' | '.$credential['email'].' | '.$credential['password']);
    }
    $this->comment('Password hanya tampil pada terminal ini dan tidak dicatat ke event audit. Jangan ambil screenshot atau salin output ke log. Password wajib diganti saat login pertama.');
})->purpose('Aktifkan satu akun operator untuk setiap K/L Penanggung Jawab');
