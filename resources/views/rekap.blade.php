@extends('layouts.app')

@section('title', 'Rekapitulasi')
@section('heading', 'Rekapitulasi Capaian')

@section('content')
@php($monthNames = [1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April', 5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus', 9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember'])
<div class="page-header">
    <h1 class="page-title">Rekapitulasi Bulanan dan Triwulanan</h1>
    <p class="page-subtitle">Hanya progres resmi Keluaran yang ditetapkan admin ditampilkan. Triwulan menggabungkan nilai resmi tiga bulan tanpa menghitung rata-rata progres.</p>
</div>

<section class="card rekap-filter-card" style="margin-bottom:18px">
    <div class="card-body">
        <search>
            <form method="GET" action="{{ route('rekap') }}" class="filter-toolbar">
                <div class="filter-toolbar-grid">
                    <div class="form-group">
                        <label class="form-label" for="rekap-year">Tahun</label>
                        <select class="form-control" id="rekap-year" name="year">
                            @foreach($years as $availableYear)
                                <option value="{{ $availableYear }}" @selected((int) $year === (int) $availableYear)>{{ $availableYear }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="form-label" for="rekap-quarter">Triwulan</label>
                        <select class="form-control" id="rekap-quarter" name="quarter">
                            <option value="">Pilih triwulan</option>
                            @foreach(range(1,4) as $quarterNumber)
                                <option value="{{ $quarterNumber }}" @selected((int) $quarter === $quarterNumber)>Triwulan {{ $quarterNumber }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="form-label" for="rekap-month">Bulan</label>
                        <select class="form-control" id="rekap-month" name="month">
                            <option value="">Semua bulan</option>
                            @foreach(range(1,12) as $monthNumber)
                                <option value="{{ $monthNumber }}" @selected((int) $month === $monthNumber)>{{ $monthNames[$monthNumber] }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="form-label" for="rekap-strategy">Strategi</label>
                        <select class="form-control" id="rekap-strategy" name="strategy">
                            <option value="">Semua strategi</option>
                            @foreach($strategyOptions as $option)
                                <option value="{{ $option->id }}" @selected((string) request('strategy') === (string) $option->id)>Strategi {{ $option->official_number }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="form-label" for="rekap-institution">Instansi PJ</label>
                        <select class="form-control" id="rekap-institution" name="institution">
                            <option value="">Semua instansi PJ</option>
                            @foreach($institutionOptions as $option)
                                <option value="{{ $option->id }}" @selected((string) request('institution') === (string) $option->id)>{{ $option->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="form-label" for="rekap-q">Cari Keluaran</label>
                        <input class="form-control" id="rekap-q" name="q" value="{{ request('q') }}" placeholder="Kode kegiatan / keluaran...">
                    </div>
                </div>
                <div class="row">
                    <button class="btn btn-primary" type="submit">Tampilkan</button>
                    <a class="btn btn-outline" href="{{ route('rekap.export', request()->query()) }}">Ekspor Excel (.xlsx)</a>
                    @if(request()->hasAny(['year', 'quarter', 'month', 'strategy', 'institution', 'q']))
                        <a class="btn btn-secondary" href="{{ route('rekap') }}">Reset</a>
                    @endif
                </div>
            </form>
        </search>
    </div>
</section>

<section class="card">
    <div class="card-header rekap-results-heading">
        <h2 class="section-title" id="rekap-results-title" style="margin:0">
            @if($quarter >= 1 && $quarter <= 4) Triwulan {{ $quarter }} {{ $year }}
            @elseif($month >= 1 && $month <= 12) {{ $monthNames[$month] }} {{ $year }}
            @else Rekap {{ $year }} @endif
        </h2>
        <div class="muted small tabular-nums">{{ $periods->count() }} bulan · {{ $outputs->count() }} Keluaran dalam cakupan akun</div>
    </div>
    <div class="card-body">
        <p class="rekap-scroll-hint">Pada layar kecil, geser tabel ke samping untuk melihat seluruh bulan.</p>
        <div class="table-wrap" role="region" tabindex="0" aria-labelledby="rekap-results-title">
        <table class="data-table rekap-table">
            <thead><tr>
                <th scope="col">Kode Kegiatan</th>
                <th scope="col">Keluaran</th>
                @foreach($periods as $period)<th scope="col">{{ $period->name }} {{ $period->year }}</th>@endforeach
            </tr></thead>
            <tbody>
            @forelse($outputs as $output)
                <tr>
                    <td class="tabular-nums"><strong>{{ $output->activity->official_code }}</strong></td>
                    <td><a href="{{ route('outputs.show', $output) }}">{{ $output->name }}</a></td>
                    @foreach($periods as $period)
                        <td class="tabular-nums">
                            @if(!$period->id)
                                <span class="muted">Periode belum dibuat</span>
                            @else
                                @php($report = $output->period_reports->get($period->id))
                                @if($report)
                                    <strong>{{ $report->progress_percentage }}%</strong>
                                    <div class="small muted">{{ $report->execution_status }}</div>
                                @else
                                    <span class="muted">Progres resmi belum ditetapkan</span>
                                @endif
                            @endif
                        </td>
                    @endforeach
                </tr>
            @empty
                <tr><td colspan="{{ max(2, $periods->count() + 2) }}" class="muted">Tidak ada Keluaran dalam kewenangan akun ini.</td></tr>
            @endforelse
            @if($outputs->isNotEmpty() && $periods->isEmpty())
                <tr><td colspan="2" class="muted">Belum ada periode bulanan untuk tahun ini.</td></tr>
            @endif
            </tbody>
        </table>
        </div>
    </div>
</section>
@endsection
