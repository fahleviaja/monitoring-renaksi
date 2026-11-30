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
            <div class="filter-toolbar-grid filter-toolbar-grid-4">
            <div class="form-group"><label class="form-label" for="audit-event">Jenis Aktivitas</label>
                <select class="form-control" id="audit-event" name="event">
                    <option value="">Semua aktivitas</option>
                    @foreach($eventTypes as $eventType)
                        @php($sample = new \App\Models\AuditEvent(['event' => $eventType]))
                        <option value="{{ $eventType }}" @selected(request('event') === $eventType)>{{ $sample->event_label }} ({{ $eventType }})</option>
                    @endforeach
                </select>
            </div>
            <div class="form-group"><label class="form-label" for="audit-user">Pengguna</label>
                <select class="form-control" id="audit-user" name="user_id">
                    <option value="">Semua pengguna</option>
                    @foreach($users as $user)
                        <option value="{{ $user->id }}" @selected((string) request('user_id') === (string) $user->id)>{{ $user->name }} ({{ $user->email }})</option>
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
                @if(request()->hasAny(['event', 'user_id', 'date_from', 'date_to']))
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
                    <th scope="col">Pengguna</th>
                    <th scope="col">Subjek</th>
                    <th scope="col">Ringkasan Perubahan</th>
                </tr>
            </thead>
            <tbody>
            @forelse($events as $event)
                <tr>
                    <td class="small">{{ $event->created_at->format('d M Y H:i:s') }}</td>
                    <td>
                        <strong>{{ $event->event_label }}</strong>
                        <div class="muted small"><code>{{ $event->event }}</code></div>
                    </td>
                    <td>{{ $event->user?->name ?? 'Sistem / CLI' }}<div class="muted small">{{ $event->user?->email ?? '—' }}</div></td>
                    <td class="small">{{ class_basename($event->subject_type) }} #{{ $event->subject_id }}</td>
                    <td class="small">
                        @if($event->before)<div class="muted">Sebelum: <code>{{ json_encode($event->before, JSON_UNESCAPED_UNICODE) }}</code></div>@endif
                        @if($event->after)<div>Sesudah: <code>{{ json_encode($event->after, JSON_UNESCAPED_UNICODE) }}</code></div>@endif
                        @if(!$event->before && !$event->after)<span class="muted">—</span>@endif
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
