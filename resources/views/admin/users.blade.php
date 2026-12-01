@extends('layouts.app')

@section('title', 'Pengguna')
@section('heading', 'Manajemen Pengguna')

@section('content')
<div class="page-header"><h1 class="page-title">Pengguna dan Hak Akses</h1><p class="page-subtitle">Satu akun aktif bersama per K/L Penanggung Jawab. Hak akses mengikuti seluruh relasi PJ pada data Perpres.</p></div>
<div class="notice notice-warning" style="margin-bottom:18px">Akun operator menggunakan email standar instansi; operator Kemenko tetap terpisah dari akun administrator. Akun Pimpinan/Eksekutif (<code>viewer</code>) bersifat baca-saja untuk seluruh Keluaran. Admin dapat menetapkan kata sandi sementara manual tanpa email; sampaikan melalui jalur resmi dan minta pengguna menggantinya setelah masuk. Instansi Terkait dapat melakukan review internal serta mengunggah dokumen, tetapi tidak dapat mengajukan laporan PJ.</div>
<section class="card" style="margin-bottom:18px"><div class="card-body row spread">
    <div><strong>{{ $missingOperatorAccounts }}</strong> K/L PJ belum memiliki akun aktif dengan kredensial awal terbit.</div>
    <form method="POST" action="{{ route('admin.users.sync-responsible') }}">@csrf<button class="btn btn-primary btn-sm" type="submit">Sinkronkan akun PJ</button></form>
</div></section>
<section class="card" style="margin-bottom:18px">
    <div class="card-header"><h2 class="section-title" style="margin:0">Buat akun</h2></div>
    <div class="card-body"><form method="POST" action="{{ route('admin.users.store') }}" class="stack">@csrf
        <div class="form-grid">
            <div class="form-group"><label class="form-label">Nama</label><input class="form-control" name="name" required maxlength="255"></div>
            <div class="form-group"><label class="form-label" for="operator-email">Email / ID login</label><input class="form-control" id="operator-email" type="email" name="email" placeholder="Pilih K/L atau isi email pimpinan" required></div>
            <div class="form-group"><label class="form-label" for="user-role">Peran</label><select class="form-control" id="user-role" name="role"><option value="operator">Operator K/L</option><option value="viewer">Pimpinan / Eksekutif (Baca-saja)</option></select></div>
            <div class="form-group" id="institution-group"><label class="form-label" for="operator-institution">Instansi <span id="institution-optional-note" class="muted small" style="display:none">(opsional untuk Pimpinan)</span></label><select class="form-control" id="operator-institution" name="institution_id" required><option value="">Pilih instansi</option>@foreach($institutions as $institution)<option value="{{ $institution->id }}" data-login-id="{{ $operatorLoginIds[$institution->id] }}">{{ $institution->name }}</option>@endforeach</select><span class="form-hint">Untuk Operator K/L, ID login mengikuti domain K/L dan diperiksa agar tidak duplikat.</span></div>
            <div class="form-group"><label class="form-label">Password awal (minimal 12 karakter)</label><input class="form-control" type="password" name="password" minlength="12" required autocomplete="new-password"></div>
            <div class="form-group"><label class="form-label">Ulangi kata sandi</label><input class="form-control" type="password" name="password_confirmation" required autocomplete="new-password"></div>
        </div>
        <div><button class="btn btn-primary" type="submit">Buat Akun</button></div>
    </form></div>
</section>
<section class="card"><div class="card-header"><h2 class="section-title" id="users-list-title" style="margin:0">Akun terdaftar</h2></div><div class="card-body table-wrap" role="region" tabindex="0" aria-labelledby="users-list-title">
    <table class="data-table"><thead><tr><th scope="col">Pengguna</th><th scope="col">Instansi</th><th scope="col">Peran</th><th scope="col">Status</th><th scope="col">Aksi</th></tr></thead><tbody>
        @foreach($users as $user)<tr>
            <td>{{ $user->name }}<div class="muted small">{{ $user->email }}</div></td><td>{{ $user->institution?->name ?? '—' }}</td><td>{{ $user->isAdmin() ? 'Administrator' : ($user->isViewer() ? 'Pimpinan (Baca-saja)' : 'Operator K/L') }}</td>
            <td>
                <span class="badge {{ $user->is_active ? 'badge-success' : 'badge-danger' }}">{{ $user->is_active ? 'Aktif' : 'Nonaktif' }}</span>
                @if($user->credentials_ready && $user->initial_credentials_issued)
                    <div style="margin-top:4px"><span class="badge badge-info">Password sudah ditetapkan</span></div>
                @else
                    <div style="margin-top:4px"><span class="badge badge-warning">Password belum ditetapkan</span></div>
                @endif
                @if($user->must_change_password)<div class="muted small" style="margin-top:2px">Menunggu pengguna mengganti kata sandi</div>@endif
            </td>
            <td>
                @if((int) $user->id !== (int) auth()->id())
                    @php($hasPassword = $user->credentials_ready && $user->initial_credentials_issued)
                    <div class="user-action-stack">
                        @if($hasPassword)
                            <details>
                                <summary class="small" style="cursor:pointer;color:var(--primary-blue);font-weight:600">Reset / ubah password sementara</summary>
                                <form method="POST" action="{{ route('admin.users.reset-password', $user) }}" class="user-action-form" style="margin-top:8px">@csrf
                                    <input class="form-control form-control-sm" type="password" name="password" minlength="12" placeholder="Kata sandi sementara (min. 12)" required autocomplete="new-password">
                                    <input class="form-control form-control-sm" type="password" name="password_confirmation" minlength="12" placeholder="Ulangi kata sandi sementara" required autocomplete="new-password">
                                    <div class="user-action-row">
                                        <button class="btn btn-outline btn-sm" type="submit">Tetapkan password sementara</button>
                                    </div>
                                </form>
                            </details>
                        @else
                            <form method="POST" action="{{ route('admin.users.reset-password', $user) }}" class="user-action-form">@csrf
                                <input class="form-control form-control-sm" type="password" name="password" minlength="12" placeholder="Kata sandi sementara (min. 12)" required autocomplete="new-password">
                                <input class="form-control form-control-sm" type="password" name="password_confirmation" minlength="12" placeholder="Ulangi kata sandi sementara" required autocomplete="new-password">
                                <div class="user-action-row">
                                    <button class="btn btn-outline btn-sm" type="submit">Tetapkan password sementara</button>
                                </div>
                            </form>
                        @endif
                        @if(! $user->isAdmin() && ! $user->is_active)
                            <form method="POST" action="{{ route('admin.users.toggle', $user) }}">@csrf<button class="btn btn-outline btn-sm" {{ ! $user->credentials_ready ? 'disabled' : '' }}>Aktifkan</button></form>
                            @if(! $user->credentials_ready)<div class="muted small">Kredensial belum siap.</div>@endif
                        @elseif($user->isAdmin())
                            <span class="muted small">Akun administrator dilindungi.</span>
                        @endif
                    </div>
                @else
                    <span class="muted small">Ubah password akun ini melalui menu Ubah kata sandi.</span>
                    @if($user->isAdmin())
                        <span class="muted small">Akun administrator dilindungi.</span>
                    @endif
                @endif
            </td>
        </tr>@endforeach
    </tbody></table>
</div></section>
@endsection

@push('scripts')
<script>
    const userRole = document.getElementById('user-role');
    const operatorInstitution = document.getElementById('operator-institution');
    const operatorEmail = document.getElementById('operator-email');
    const optionalNote = document.getElementById('institution-optional-note');

    function syncRoleFields() {
        if (!userRole || !operatorInstitution) return;
        const isOperator = userRole.value === 'operator';
        operatorInstitution.required = isOperator;
        if (optionalNote) optionalNote.style.display = isOperator ? 'none' : 'inline';
        if (isOperator && operatorEmail) {
            const selectedOption = operatorInstitution.selectedOptions[0];
            if (selectedOption && selectedOption.dataset.loginId) {
                operatorEmail.value = selectedOption.dataset.loginId;
            }
        }
    }

    if (userRole) {
        userRole.addEventListener('change', syncRoleFields);
        syncRoleFields();
    }

    if (operatorInstitution && operatorEmail) {
        operatorInstitution.addEventListener('change', () => {
            if (userRole && userRole.value !== 'operator') return;
            const selectedOption = operatorInstitution.selectedOptions[0];
            operatorEmail.value = selectedOption ? selectedOption.dataset.loginId : '';
        });
    }
</script>
@endpush
