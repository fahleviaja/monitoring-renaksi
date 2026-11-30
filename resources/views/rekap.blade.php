@extends('layouts.app')

@section('title', 'Rekapitulasi')
@section('heading', 'Rekapitulasi Capaian')

@section('content')
@php($monthNames = [1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April', 5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus', 9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember'])
<div class="page-header">
    <h1 class="page-title">Rekapitulasi Bulanan dan Triwulanan</h1>
    <p class="page-subtitle">Hanya progres resmi Keluaran yang ditetapkan admin ditampilkan. Triwulan menggabungkan nilai resmi tiga bulan tanpa menghitung rata-rata progres.</p>
</div>
<section class="card rekap-filter-card">
    <div class="card-body">
        <form method="GET" action="{{ route('rekap') }}" class="rekap-filter-grid">
            <label class="form-group" for="rekap-year"><span class="form-label">Tahun</span>
                <select class="form-control" id="rekap-year" name="year">
                    @foreach($years as $availableYear)
                        <option value="{{ $availableYear }}" @selected((int) $year === (int) $availableYear)>{{ $availableYear }}</option>
                    @endforeach
                </select>
            </label>
            <label class="form-group" for="rekap-quarter"><span class="form-label">Triwulan</span>
                <select class="form-control" id="rekap-quarter" name="quarter">
                    <option value="">Pilih triwulan</option>
                    @foreach(range(1,4) as $quarterNumber)
                        <option value="{{ $quarterNumber }}" @selected((int) $quarter === $quarterNumber)>Triwulan {{ $quarterNumber }}</option>
                    @endforeach
                </select>
            </label>
            <label class="form-group" for="rekap-month"><span class="form-label">Bulan</span>
                <select class="form-control" id="rekap-month" name="month">
                    <option value="">Semua bulan</option>
                    @foreach(range(1,12) as $monthNumber)
                        <option value="{{ $monthNumber }}" @selected((int) $month === $monthNumber)>{{ $monthNames[$monthNumber] }}</option>
                    @endforeach
                </select>
            </label>
            <button class="btn btn-primary" type="submit">Tampilkan</button>
        </form>
    </div>
</section>

<section class="card">
    <div class="card-header rekap-results-heading">
        <h2 class="section-title" style="margin:0">
            @if($quarter >= 1 && $quarter <= 4) Triwulan {{ $quarter }} {{ $year }}
            @elseif($month >= 1 && $month <= 12) {{ $monthNames[$month] }} {{ $year }}
            @else Rekap {{ $year }} @endif
        </h2>
        <div class="muted small">{{ $periods->count() }} bulan · {{ $outputs->count() }} Keluaran dalam cakupan akun</div>
    </div>
    <div class="card-body">
        <p class="rekap-scroll-hint">Pada layar kecil, geser tabel ke samping untuk melihat seluruh bulan.</p>
        <div class="table-wrap">
        <table class="data-table rekap-table">
            <thead><tr>
                <th>Kode Kegiatan</th>
                <th>Keluaran</th>
                @foreach($periods as $period)<th>{{ $period->name }} {{ $period->year }}</th>@endforeach
            </tr></thead>
            <tbody>
            @forelse($outputs as $output)
                <tr>
                    <td>{{ $output->activity->official_code }}</td>
                    <td><a href="{{ route('outputs.show', $output) }}">{{ $output->name }}</a></td>
                    @foreach($periods as $period)
                        <td>
                            @if(!$period->id)
                                <span class="muted">Periode belum dibuat</span>
                            @else
                                @php($report = $output->period_reports->get($period->id))
                                @if($report)
                                    <strong>{{ $report->progress_percentage }}%</strong>
                                    <div class="small">{{ $report->execution_status }}</div>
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
