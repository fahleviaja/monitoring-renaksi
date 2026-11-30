@extends('layouts.app')

@section('title', 'Jejak Audit')
@section('heading', 'Jejak Audit Sistem')

@section('content')
<div class="page-header">
    <h1 class="page-title">Jejak Audit Aktivitas</h1>
    <p class="page-subtitle">Catatan seluruh transaksi pelaporan, penetapan progres resmi, perubahan periode, dan pengelolaan akun.</p>
</div>

<section class="card" style="margin-bottom:18px">
    <div class="card-body">
        <search>
        <form method="GET" action="{{ route('admin.audit-logs') }}" class="filter-toolbar">
            <div class="filter-toolbar-grid">
            <div class="form-group"><label class="form-label" for="audit-category">Kategori Aktivitas</label>
                <select class="form-control" id="audit-category" name="category">
                    <option value="">Semua kategori</option>
                    @foreach($categories as $categoryName)
                        <option value="{{ $categoryName }}" @selected(request('category') === $categoryName)>{{ $categoryName }}</option>
                    @endforeach
                </select>
            </div>
            <div class="form-group"><label class="form-label" for="audit-event">Jenis Aktivitas</label>
                <select class="form-control" id="audit-event" name="event">
                    <option value="">Semua aktivitas</option>
                    @foreach($eventTypes as $eventType => $eventLabel)
                        <option value="{{ $eventType }}" @selected(request('event') === $eventType)>{{ $eventLabel }}</option>
                    @endforeach
                </select>
            </div>
            <div class="form-group"><label class="form-label" for="audit-institution">Instansi</label>
                <select class="form-control" id="audit-institution" name="institution">
                    <option value="">Semua instansi</option>
                    @foreach($institutions as $institution)
                        <option value="{{ $institution->id }}" @selected((string) request('institution') === (string) $institution->id)>{{ $institution->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="form-group"><label class="form-label" for="audit-user">Pengguna / Instansi</label>
                <select class="form-control" id="audit-user" name="user_id">
                    <option value="">Semua pengguna</option>
                    @foreach($users as $user)
                        <option value="{{ $user->id }}" @selected((string) request('user_id') === (string) $user->id)>{{ $user->institution?->name ?? $user->name }} ({{ $user->email }})</option>
                    @endforeach
                </select>
            </div>
            <div class="form-group"><label class="form-label" for="audit-from">Dari tanggal</label>
                <input class="form-control" id="audit-from" type="date" name="date_from" value="{{ request('date_from') }}">
            </div>
            <div class="form-group"><label class="form-label" for="audit-to">Sampai tanggal</label>
                <input class="form-control" id="audit-to" type="date" name="date_to" value="{{ request('date_to') }}">
            </div>
            </div>
            <div class="row">
                <button class="btn btn-primary" type="submit">Filter</button>
                @if(request()->hasAny(['category', 'event', 'institution', 'user_id', 'date_from', 'date_to']))
                    <a class="btn btn-secondary" href="{{ route('admin.audit-logs') }}">Reset</a>
                @endif
            </div>
        </form>
        </search>
    </div>
</section>

<section class="card">
    <div class="card-header row spread">
        <h2 class="section-title" id="audit-table-title" style="margin:0">Riwayat Tercatat</h2>
        <span class="muted small tabular-nums">Total {{ $events->total() }} entri</span>
    </div>
    <div class="card-body table-wrap" role="region" tabindex="0" aria-labelledby="audit-table-title">
        <table class="data-table">
            <thead>
                <tr>
                    <th scope="col">Waktu</th>
                    <th scope="col">Aktivitas</th>
                    <th scope="col">Pelaku / Instansi</th>
                    <th scope="col">Objek Terkait</th>
                    <th scope="col">Perubahan yang Dilakukan</th>
                </tr>
            </thead>
            <tbody>
            @forelse($events as $event)
                @php($row = $presentedEvents[$event->id] ?? null)
                <tr>
                    <td class="small tabular-nums" style="white-space:nowrap">{{ $event->created_at->format('d M Y, H:i') }}</td>
                    <td><strong>{{ $event->event_label }}</strong></td>
                    <td>
                        <div>{{ $row['actor_name'] ?? ($event->user?->name ?? 'Sistem / CLI') }}</div>
                        <div class="muted small">{{ $row['actor_meta'] ?? '—' }}</div>
                    </td>
                    <td class="small">
                        @if(!empty($row['subject_url']))
                            <a href="{{ $row['subject_url'] }}"><strong>{{ $row['subject_title'] }}</strong></a>
                        @else
                            <strong>{{ $row['subject_title'] ?? (class_basename($event->subject_type).' #'.$event->subject_id) }}</strong>
                        @endif
                        @if(!empty($row['subject_meta']))
                            <div class="muted small">{{ $row['subject_meta'] }}</div>
                        @endif
                    </td>
                    <td class="small">
                        <ul class="audit-changes-list">
                            @foreach(($row['changes'] ?? ['—']) as $line)
                                <li>{{ $line }}</li>
                            @endforeach
                        </ul>
                    </td>
                </tr>
            @empty
                <tr><td colspan="5" class="muted">Belum ada catatan aktivitas yang sesuai filter.</td></tr>
            @endforelse
            </tbody>
        </table>
        @if($events->hasPages())
            <div class="row spread table-pagination-footer">
                <span class="muted small">Halaman {{ $events->currentPage() }} dari {{ $events->lastPage() }}</span>
                <div class="row">
                    @if($events->onFirstPage())
                        <span class="btn btn-outline btn-sm" aria-disabled="true">← Sebelumnya</span>
                    @else
                        <a class="btn btn-outline btn-sm" href="{{ $events->previousPageUrl() }}">← Sebelumnya</a>
                    @endif
                    @if($events->hasMorePages())
                        <a class="btn btn-outline btn-sm" href="{{ $events->nextPageUrl() }}">Berikutnya →</a>
                    @else
                        <span class="btn btn-outline btn-sm" aria-disabled="true">Berikutnya →</span>
                    @endif
                </div>
            </div>
        @endif
    </div>
</section>
@endsection
