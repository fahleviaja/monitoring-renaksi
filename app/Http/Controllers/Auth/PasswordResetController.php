<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\AuditEvent;
use App\Models\User;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Contracts\Auth\PasswordBroker as PasswordBrokerStatus;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password as PasswordRule;
use Illuminate\View\View;

class PasswordResetController extends Controller
{
    public function create(): View
    {
        return view('auth.forgot-password');
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate(['email' => ['required', 'email']]);

        if (! config('mail.smtp_ready')) {
            return back()
                ->withErrors(['email' => 'Email pemulihan belum dapat dikirim. Administrator perlu mengonfigurasi MAIL_MAILER, MAIL_HOST, dan MAIL_FROM_ADDRESS terlebih dahulu.'])
                ->onlyInput('email');
        }

        $status = Password::sendResetLink($data);
        if ($status === PasswordBrokerStatus::RESET_THROTTLED) {
            return back()->withErrors(['email' => 'Permintaan reset terlalu sering. Silakan coba kembali beberapa saat lagi.']);
        }

        return back()->with('status', 'Jika alamat email terdaftar, tautan reset akan dikirim ke alamat tersebut.');
    }

    public function edit(Request $request, string $token): View
    {
        return view('auth.reset-password', [
            'token' => $token,
            'email' => $request->query('email', ''),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'token' => ['required', 'string'],
            'email' => ['required', 'email'],
            'password' => ['required', 'confirmed', PasswordRule::min(12)],
        ]);

        $status = Password::reset($data, function ($user) use ($data): void {
            $beforeMustChange = (bool) $user->must_change_password;
            $user->forceFill([
                'password' => $data['password'],
                'admin_visible_password' => $data['password'],
                'remember_token' => Str::random(60),
                'must_change_password' => false,
                'credentials_ready' => true,
                'initial_credentials_issued' => true,
            ])->save();

            AuditEvent::create([
                'user_id' => $user->id,
                'event' => 'user.password_reset',
                'subject_type' => User::class,
                'subject_id' => $user->id,
                'before' => ['must_change_password' => $beforeMustChange],
                'after' => ['must_change_password' => false],
            ]);

            event(new PasswordReset($user));
        });

        if ($status !== PasswordBrokerStatus::PASSWORD_RESET) {
            return back()->withErrors(['email' => __($status)])->withInput($request->only('email'));
        }

        return redirect()->route('login')->with('status', 'Kata sandi berhasil direset. Silakan masuk dengan kata sandi baru.');
    }
}
