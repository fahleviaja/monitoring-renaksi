<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\AuditEvent;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class AuthenticatedSessionController extends Controller
{
    public function create(): View
    {
        return view('auth.login');
    }

    public function store(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        if (! Auth::attempt($credentials, $request->boolean('remember'))) {
            return back()->withErrors(['email' => 'Email atau kata sandi tidak valid.'])->onlyInput('email');
        }

        if (! $request->user()->is_active) {
            Auth::logout();

            return back()->withErrors(['email' => 'Akun dinonaktifkan. Hubungi administrator.']);
        }

        if ($request->user()->isOperator() && ! $request->user()->initial_credentials_issued) {
            Auth::logout();

            return back()->withErrors(['email' => 'Kredensial awal operator belum diterbitkan administrator.']);
        }

        $request->session()->regenerate();

        $response = redirect()->intended(route('dashboard'));
        if ($request->user()->must_change_password) {
            $response->with('password_reminder', true);
        }

        return $response;
    }

    public function editPassword(): View
    {
        return view('auth.password-change');
    }

    public function updatePassword(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'confirmed', Password::min(12)],
        ]);

        $user = $request->user();
        $beforeMustChange = (bool) $user->must_change_password;
        DB::transaction(function () use ($user, $data, $beforeMustChange): void {
            $user->update([
                'password' => $data['password'],
                'admin_visible_password' => $data['password'],
                'must_change_password' => false,
            ]);

            AuditEvent::create([
                'user_id' => $user->id,
                'event' => 'user.password_changed',
                'subject_type' => User::class,
                'subject_id' => $user->id,
                'before' => ['must_change_password' => $beforeMustChange],
                'after' => ['must_change_password' => false],
            ]);
        });
        $request->session()->regenerate();

        return redirect()->route('dashboard')->with('status', 'Kata sandi berhasil diganti.');
    }

    public function destroy(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
