<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditEvent;
use App\Models\Institution;
use App\Models\User;
use App\Services\ResponsibleInstitutionAccountProvisioner;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class UserManagementController extends Controller
{
    public function index(ResponsibleInstitutionAccountProvisioner $provisioner): View
    {
        $responsibleInstitutionIds = DB::table('output_institutions')
            ->where('role', 'responsible')
            ->distinct()
            ->pluck('institution_id');
        $operatorInstitutionIds = User::query()
            ->where('role', 'operator')
            ->where('is_active', true)
            ->where('initial_credentials_issued', true)
            ->whereIn('institution_id', $responsibleInstitutionIds)
            ->pluck('institution_id');

        $institutions = Institution::query()
            ->whereHas('outputs', fn ($query) => $query
                ->where('output_institutions.role', 'responsible'))
            ->orderBy('name')
            ->get();

        return view('admin.users', [
            'users' => User::query()->with('institution')->orderBy('name')->get(),
            'institutions' => $institutions,
            'operatorLoginIds' => $institutions->mapWithKeys(fn (Institution $institution): array => [
                $institution->id => $provisioner->loginIdFor($institution),
            ]),
            'missingOperatorAccounts' => $responsibleInstitutionIds->diff($operatorInstitutionIds)->count(),
        ]);
    }

    public function store(Request $request, ResponsibleInstitutionAccountProvisioner $provisioner): RedirectResponse
    {
        $role = $request->input('role', 'operator');
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'role' => ['required', 'in:operator,viewer'],
            'institution_id' => [$role === 'operator' ? 'required' : 'nullable', 'exists:institutions,id'],
            'password' => ['required', 'confirmed', Password::min(12)],
        ]);
        $data['email'] = strtolower($data['email']);

        if ($data['role'] === 'operator') {
            if (! Institution::query()
                ->whereKey($data['institution_id'])
                ->whereHas('outputs', fn ($query) => $query->where('output_institutions.role', 'responsible'))
                ->exists()) {
                throw ValidationException::withMessages([
                    'institution_id' => 'Akun operator hanya dapat dibuat untuk K/L yang menjadi Penanggung Jawab.',
                ]);
            }
            $institution = Institution::query()->findOrFail($data['institution_id']);
            if ($data['email'] !== $provisioner->loginIdFor($institution)) {
                throw ValidationException::withMessages([
                    'email' => 'ID login operator harus mengikuti alamat standar K/L yang dipilih.',
                ]);
            }
        }

        $user = DB::transaction(function () use ($data): User {
            if ($data['role'] === 'operator') {
                Institution::query()->lockForUpdate()->findOrFail($data['institution_id']);

                if (User::query()
                    ->where('institution_id', $data['institution_id'])
                    ->where('role', 'operator')
                    ->exists()) {
                    throw ValidationException::withMessages([
                        'institution_id' => 'K/L tersebut sudah memiliki akun operator.',
                    ]);
                }
            }

            return User::create($data + [
                'is_active' => true,
                'credentials_ready' => true,
                'must_change_password' => true,
                'initial_credentials_issued' => true,
            ]);
        });

        AuditEvent::create([
            'user_id' => auth()->id(),
            'event' => 'user.created',
            'subject_type' => User::class,
            'subject_id' => $user->id,
            'after' => $user->only(['name', 'email', 'role', 'institution_id', 'is_active']),
        ]);

        return back()->with('status', 'Akun pengguna dibuat.');
    }

    public function toggle(User $user): RedirectResponse
    {
        abort_if($user->isAdmin(), 422, 'Akun administrator tidak dapat diubah dari pengelolaan akun K/L.');
        abort_unless($user->isOperator() || $user->isViewer(), 404);
        if (! $user->is_active) {
            abort_unless(
                $user->credentials_ready && $user->initial_credentials_issued,
                422,
                'Terbitkan kredensial awal sebelum mengaktifkan akun.'
            );
            if ($user->isOperator()) {
                abort_unless(
                    Institution::query()
                        ->whereKey($user->institution_id)
                        ->whereHas('outputs', fn ($query) => $query->where('output_institutions.role', 'responsible'))
                        ->exists(),
                    422,
                    'Akun hanya dapat diaktifkan untuk K/L Penanggung Jawab.'
                );
                abort_if(
                    User::query()
                        ->where('institution_id', $user->institution_id)
                        ->where('role', 'operator')
                        ->where('is_active', true)
                        ->where('id', '!=', $user->id)
                        ->exists(),
                    422,
                    'K/L ini sudah memiliki akun operator aktif.'
                );
            }
        }

        $before = ['is_active' => $user->is_active];
        DB::transaction(function () use ($user, $before): void {
            $user->update(['is_active' => ! $user->is_active]);
            AuditEvent::create([
                'user_id' => auth()->id(),
                'event' => 'user.status_changed',
                'subject_type' => User::class,
                'subject_id' => $user->id,
                'before' => $before,
                'after' => ['is_active' => $user->is_active],
            ]);
        });

        return back()->with('status', 'Status akun pengguna diperbarui.');
    }

    public function resetPassword(Request $request, User $user): RedirectResponse
    {
        abort_if(
            (int) $request->user()->getKey() === (int) $user->getKey(),
            422,
            'Gunakan fitur ubah kata sandi untuk akun yang sedang digunakan.'
        );
        $data = $request->validate([
            'password' => ['required', 'confirmed', Password::min(12)],
        ]);

        DB::transaction(function () use ($data, $user): void {
            $before = ['must_change_password' => $user->must_change_password];
            $user->forceFill([
                'password' => $data['password'],
                'admin_visible_password' => $data['password'],
                'remember_token' => Str::random(60),
                'must_change_password' => true,
                'credentials_ready' => true,
                'initial_credentials_issued' => true,
            ])->save();
            DB::table(config('auth.passwords.'.config('auth.defaults.passwords').'.table'))
                ->where('email', $user->email)
                ->delete();
            AuditEvent::create([
                'user_id' => auth()->id(),
                'event' => 'user.password_reset_manually',
                'subject_type' => User::class,
                'subject_id' => $user->id,
                'before' => $before,
                'after' => ['must_change_password' => true, 'temporary_password_set' => true],
            ]);
        });

        return back()->with('status', 'Kata sandi sementara berhasil ditetapkan. Sampaikan melalui jalur resmi dan minta pengguna menggantinya setelah masuk.');
    }

    public function syncResponsibleInstitutions(ResponsibleInstitutionAccountProvisioner $provisioner): RedirectResponse
    {
        $result = $provisioner->sync(auth()->user());

        return back()->with(
            'status',
            count($result['created']).' akun baru dibuat; '.$result['existing'].' akun tersedia. Operator dapat menggunakan fitur lupa kata sandi untuk mengatur akses.',
        );
    }
}
