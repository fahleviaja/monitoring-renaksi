@extends('layouts.app')

@section('title', 'Pengguna')
@section('heading', 'Manajemen Pengguna')

@section('content')
<div class="page-header"><h1 class="page-title">Pengguna dan Hak Akses</h1><p class="page-subtitle">Satu akun aktif bersama per K/L Penanggung Jawab. Hak akses mengikuti seluruh relasi PJ pada data Perpres.</p></div>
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
                @if($user->isOperator())
                    <div class="small" style="margin-top:4px">
                        @if($user->admin_visible_password)
                            Sandi: <code>{{ $user->admin_visible_password }}</code>
                        @else
                            <span class="muted">Sandi belum terekam — gunakan Reset Sandi</span>
                        @endif
                    </div>
                @endif
            </td>
            <td>
                @if($user->isOperator())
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
                    </div>
                @elseif($user->isAdmin())
                    <span class="muted small">Akun administrator dilindungi</span>
                @else
                    <span class="muted small">—</span>
                @endif
            </td>
        </tr>@endforeach
    </tbody></table>
</div></section>
@endsection

