@extends('layouts.app')

@section('title', 'Periode Pelaporan')
@section('heading', 'Pengaturan Periode Pelaporan')

@section('content')
@php($monthNames = [1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April', 5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus', 9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember'])
<div class="page-header"><h1 class="page-title">Periode Pelaporan</h1><p class="page-subtitle">Periode bulanan dan deadline pelaporan dikelola terpisah dari target penyelesaian Renaksi dalam Perpres.</p></div>
<section class="card" style="margin-bottom:18px">
    <div class="card-header"><h2 class="section-title" style="margin:0">Buat periode</h2></div>
    <div class="card-body"><form method="POST" action="{{ route('admin.periods.store') }}" class="stack">@csrf
        <div class="form-grid">
            <div class="form-group"><label class="form-label" for="period-name">Nama periode</label><input class="form-control" id="period-name" name="name" required placeholder="Contoh: Januari"></div>
            <div class="form-group"><label class="form-label" for="period-year">Tahun</label><input class="form-control" id="period-year" type="number" name="year" min="2000" max="2100" required></div>
            <div class="form-group"><label class="form-label" for="period-month">Bulan</label><select class="form-control" id="period-month" name="month" required>@foreach($monthNames as $month => $monthName)<option value="{{ $month }}">{{ $monthName }}</option>@endforeach</select></div>
            <div class="form-group"><label class="form-label" for="period-starts">Awal bulan</label><input class="form-control" id="period-starts" type="date" name="starts_at"></div>
            <div class="form-group"><label class="form-label" for="period-ends">Akhir bulan</label><input class="form-control" id="period-ends" type="date" name="ends_at"></div>
            <div class="form-group"><label class="form-label" for="period-status">Status awal</label><select class="form-control" id="period-status" name="status"><option value="closed">Ditutup</option><option value="open">Dibuka</option></select></div>
        </div>
        <div><button class="btn btn-primary" type="submit">Simpan Periode</button></div>
    </form></div>
</section>
<section class="card"><div class="card-header"><h2 class="section-title" id="periods-list-title" style="margin:0">Daftar Periode</h2></div><div class="card-body table-wrap" role="region" tabindex="0" aria-labelledby="periods-list-title">
    <table class="data-table"><thead><tr><th scope="col">Periode</th><th scope="col">Tanggal kalender laporan</th><th scope="col">Status</th><th scope="col">Laporan</th><th scope="col">Aksi</th></tr></thead><tbody>
        @forelse($periods as $period)<tr>
            <td><a href="{{ route('admin.periods', ['period' => $period->id]) }}">{{ $period->name }} {{ $period->year }}</a></td>
            <td>{{ $period->starts_at?->format('d/m/Y') ?? '—' }} – {{ $period->ends_at?->format('d/m/Y') ?? '—' }}</td>
            <td><span class="badge {{ $period->status === 'open' ? 'badge-success' : 'badge-neutral' }}">{{ $period->status === 'open' ? 'Dibuka' : 'Ditutup' }}</span></td>
            <td>{{ $period->reports_count }}</td>
            <td>
                <div class="row" style="gap:8px">
                    <form method="POST" action="{{ route('admin.periods.toggle', $period) }}">@csrf<button class="btn btn-outline btn-sm">{{ $period->status === 'open' ? 'Tutup' : 'Buka' }}</button></form>
                    @if($period->reports_count === 0)
                        <form method="POST" action="{{ route('admin.periods.destroy', $period) }}" onsubmit="return confirm('Hapus periode kosong ini?')">@csrf @method('DELETE')<button class="btn btn-danger btn-sm">Hapus</button></form>
                    @endif
                </div>
            </td>
        </tr>        @empty<tr><td colspan="5" class="muted">Belum ada periode bulanan.</td></tr>@endforelse
    </tbody></table>
</div></section>
@if($selectedPeriod)
<section class="card" id="schedules" style="margin-top:18px"><div class="card-header">
    <h2 class="section-title" style="margin:0">Deadline per Keluaran · {{ $selectedPeriod->name }} {{ $selectedPeriod->year }}</h2>
</div><div class="card-body stack">
    <p class="muted small">Deadline dan batas revisi di bawah ini tidak mengubah target waktu penyelesaian Renaksi dalam Perpres.</p>
    <form method="POST" action="{{ route('admin.periods.bulk-schedule', $selectedPeriod) }}" class="notice stack" style="color:var(--text-primary)">
        @csrf
        <strong>Terapkan Deadline Massal</strong>
        <div class="form-grid form-grid-2">
            <label class="form-group"><span class="form-label">Deadline laporan awal</span><input class="form-control" type="datetime-local" name="due_at" required></label>
            <label class="form-group"><span class="form-label">Maks. revisi</span><input class="form-control" type="number" name="max_revisions" min="0" max="20" value="1" required></label>
            <label class="form-group"><span class="form-label">Deadline revisi</span><input class="form-control" type="datetime-local" name="revision_deadline_at"></label>
            <label class="form-group"><span class="form-label">Cakupan</span>
                <select class="form-control" name="scope">
                    <option value="missing_only">Hanya Keluaran yang belum punya jadwal</option>
                    <option value="all">Timpa semua Keluaran ber-PJ</option>
                </select>
            </label>
        </div>
        <div><button class="btn btn-primary btn-sm" type="submit">Terapkan Massal</button></div>
    </form>
    <form method="GET" action="{{ route('admin.periods') }}#schedules" class="row">
        <input type="hidden" name="period" value="{{ $selectedPeriod->id }}">
        <input class="form-control" style="max-width:260px" name="q" value="{{ request('q') }}" placeholder="Cari keluaran / kode kegiatan...">
        <select class="form-control" style="max-width:260px" name="institution">
            <option value="">Semua Instansi PJ</option>
            @foreach($responsibleInstitutions as $inst)
                <option value="{{ $inst->id }}" @selected((string) request('institution') === (string) $inst->id)>{{ $inst->name }}</option>
            @endforeach
        </select>
        <button class="btn btn-outline btn-sm" type="submit">Filter Keluaran</button>
        @if(request()->hasAny(['q', 'institution']))
            <a class="btn btn-outline btn-sm" href="{{ route('admin.periods', ['period' => $selectedPeriod->id]) }}#schedules">Reset</a>
        @endif
        <span class="muted small">{{ $outputs->count() }} Keluaran ditampilkan</span>
    </form>
    <div class="table-wrap"><table class="data-table"><thead><tr><th>Keluaran / PJ</th><th>Deadline laporan awal</th><th>Maks. revisi</th><th>Deadline revisi</th><th>Simpan</th></tr></thead><tbody>
    @foreach($outputs as $output)
        @php($schedule = $schedules->get($output->id))
        <tr><td>{{ $output->name }}<div class="muted small">{{ $output->institutions->pluck('name')->join(', ') }}</div></td>
            <td colspan="4">
                <form method="POST" action="{{ route('admin.periods.schedule', [$selectedPeriod, $output]) }}" class="row">
                    @csrf
                    <input class="form-control" style="max-width:210px" type="datetime-local" name="due_at" value="{{ $schedule?->due_at?->format('Y-m-d\TH:i') }}" required aria-label="Deadline laporan awal">
                    <input class="form-control" style="max-width:130px" type="number" name="max_revisions" min="0" max="20" value="{{ $schedule?->max_revisions ?? 0 }}" required aria-label="Maksimal revisi">
                    <input class="form-control" style="max-width:210px" type="datetime-local" name="revision_deadline_at" value="{{ $schedule?->revision_deadline_at?->format('Y-m-d\TH:i') }}" aria-label="Deadline revisi">
                    <button class="btn btn-outline btn-sm" type="submit">Simpan</button>
                </form>
            </td>
        </tr>
    @endforeach
    @if($outputs->isEmpty())<tr><td colspan="5" class="muted">Tidak ada Keluaran dengan Penanggung Jawab.</td></tr>@endif
    </tbody></table></div>
</div></section>
@endif
@endsection
