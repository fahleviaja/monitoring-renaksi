@extends('layouts.app')

@section('title', 'Monitoring & Evaluasi')
@section('heading', 'Monitoring & Evaluasi')

@section('content')
@php($hasFilter = request()->hasAny(['q','strategy','responsible_institution','related_institution','status']))
<div class="page-header">
    <h1 class="page-title">Rencana Aksi dan Pemantauan</h1>
    <p class="page-subtitle">Hierarki resmi: Strategi → Sub Strategi (jika tercantum) → Program → Sasaran Program → Kegiatan → Keluaran.</p>
</div>

<section class="card monev-filter-card" style="margin-bottom:18px">
    <div class="card-header row spread">
        <div>
            <h2 class="section-title" style="margin:0">Pencarian &amp; Filter Data Master Perpres</h2>
            <p class="muted small" style="margin-top:2px">Target waktu penyelesaian adalah informasi master, terpisah dari periode pelaporan bulanan.</p>
        </div>
    </div>
    <div class="card-body">
        <search>
            <form method="GET" action="{{ route('monev') }}" class="filter-toolbar">
                <div class="filter-toolbar-grid">
                    <div class="form-group filter-span-2">
                        <label class="form-label" for="monev-q">Kata kunci</label>
                        <input class="form-control" id="monev-q" name="q" value="{{ request('q') }}" placeholder="Cari strategi, program, keluaran...">
                    </div>
                    <div class="form-group">
                        <label class="form-label" for="monev-strategy">Strategi</label>
                        <select class="form-control" id="monev-strategy" name="strategy">
                            <option value="">Semua Strategi</option>
                            @foreach($strategyOptions as $option)<option value="{{ $option->id }}" @selected((string) request('strategy') === (string) $option->id)>Strategi {{ $option->official_number }}</option>@endforeach
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="form-label" for="monev-pj">Instansi Penanggung Jawab</label>
                        <select class="form-control" id="monev-pj" name="responsible_institution">
                            <option value="">Semua Instansi PJ</option>
                            @foreach($responsibleInstitutionOptions as $option)<option value="{{ $option->id }}" @selected((string) request('responsible_institution') === (string) $option->id)>{{ $option->name }}</option>@endforeach
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="form-label" for="monev-related">Instansi Terkait</label>
                        <select class="form-control" id="monev-related" name="related_institution">
                            <option value="">Semua Instansi Terkait</option>
                            @foreach($relatedInstitutionOptions as $option)<option value="{{ $option->id }}" @selected((string) request('related_institution') === (string) $option->id)>{{ $option->name }}</option>@endforeach
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="form-label" for="monev-status">Status Progres</label>
                        <select class="form-control" id="monev-status" name="status">
                            <option value="">Semua status</option>
                            <option value="belum_disetujui" @selected(request('status') === 'belum_disetujui')>Belum Disetujui</option>
                            <option value="dalam_proses" @selected(request('status') === 'dalam_proses')>Dalam Proses</option>
                            <option value="terlaksana" @selected(request('status') === 'terlaksana')>Terlaksana</option>
                            <option value="tidak_terlaksana" @selected(request('status') === 'tidak_terlaksana')>Tidak Terlaksana</option>
                        </select>
                    </div>
                </div>
                <div class="row">
                    <button class="btn btn-primary" type="submit">Terapkan Filter</button>
                    @if($hasFilter)<a class="btn btn-outline" href="{{ route('monev') }}">Reset</a>@endif
                </div>
            </form>
        </search>
    </div>
</section>

<div class="row spread" style="margin-bottom:14px">
    <span class="muted small tabular-nums"><strong>{{ $resultsCount }}</strong> Keluaran sesuai pencarian dan filter.</span>
    <div class="row">
        <a class="btn btn-outline btn-sm" href="{{ route('monev.export', request()->query()) }}">Ekspor Excel (.xlsx)</a>
        <button class="btn btn-secondary btn-sm" type="button" onclick="toggleAllDetails(true)">Buka Semua</button>
        <button class="btn btn-secondary btn-sm" type="button" onclick="toggleAllDetails(false)">Tutup Semua</button>
    </div>
</div>

<div class="content-stack">
@forelse($tree as $strategyNode)
    @php($strategy = $strategyNode['strategy'])
    @php($strategyOutputCount = collect($strategyNode['programs'])->sum(fn($p) => collect($p['targets'])->sum(fn($t) => collect($t['activities'])->sum(fn($a) => count($a['outputs'])))))
    <section class="card strategy-card-{{ $strategy->official_number }}">
        <div class="card-header">
            <div class="monev-strategy-head">
                <div class="monev-strategy-title"><span class="badge badge-primary" style="flex-shrink:0">Strategi {{ $strategy->official_number }}</span><strong style="font-size:15px">{{ $strategy->name }}</strong></div>
                <span class="badge badge-neutral tabular-nums" style="flex-shrink:0">{{ $strategyOutputCount }} keluaran</span>
            </div>
        </div>
        <div class="card-body">
        @foreach($strategyNode['programs'] as $programNode)
            @php($program = $programNode['program'])
            @php($programOutputCount = collect($programNode['targets'])->sum(fn($t) => collect($t['activities'])->sum(fn($a) => count($a['outputs']))))
            <details class="tree-level tree-accordion" @if($hasFilter) open @endif>
                <summary class="tree-toggle">Program · {{ $program->name }} <span class="muted small tabular-nums">({{ $programOutputCount }} keluaran)</span></summary>
                <div class="tree-content">
                    @if($program->subStrategy)<div class="notice small" style="margin-bottom:10px">Sub Strategi: {{ $program->subStrategy->name }}</div>@endif
                    @foreach($programNode['targets'] as $targetNode)
                        @php($target = $targetNode['target'])
                        <details class="tree-level tree-accordion" @if($hasFilter) open @endif>
                            <summary class="tree-toggle">Sasaran Program · {{ $target?->name ?? 'Sasaran tidak teridentifikasi pada ekstraksi' }}</summary>
                            <div class="tree-content">
                            @foreach($targetNode['activities'] as $activityNode)
                                @php($activity = $activityNode['activity'])
                                <details class="tree-level tree-accordion" @if($hasFilter) open @endif>
                                    <summary class="tree-toggle">Kegiatan {{ $activity->official_code }} · {{ $activity->name }}</summary>
                                    <div class="tree-content table-wrap" role="region" tabindex="0" aria-label="Keluaran Kegiatan {{ $activity->official_code }}">
                                        <table class="data-table">
                                            <thead><tr><th scope="col">Keluaran</th><th scope="col">Instansi Penanggung Jawab</th><th scope="col">Target waktu penyelesaian</th><th scope="col">Progres disetujui</th><th scope="col">Aksi</th></tr></thead>
                                            <tbody>
                                            @foreach($activityNode['outputs'] as $output)
                                                @php($responsible = $output->institutions->where('pivot.role', 'responsible'))
                                                @php($progress = $output->current_progress)
                                                <tr>
                                                    <td>{{ $output->name }}</td>
                                                    <td>{{ $responsible->pluck('name')->join(', ') ?: 'Belum dipetakan' }}</td>
                                                    <td>{{ $output->target_completion ?? 'Tidak tercantum' }}</td>
                                                    <td class="tabular-nums">
                                                        @if($progress === null)<span class="badge badge-neutral">Belum ada laporan disetujui</span>
                                                        @else<span class="badge {{ $progress === 100 ? 'badge-success' : 'badge-info' }}">{{ $progress }}%</span>@endif
                                                    </td>
                                                    <td><a class="btn btn-outline btn-sm" href="{{ route('outputs.show', $output) }}">Detail</a></td>
                                                </tr>
                                            @endforeach
                                            </tbody>
                                        </table>
                                    </div>
                                </details>
                            @endforeach
                            </div>
                        </details>
                    @endforeach
                </div>
            </details>
        @endforeach
        </div>
    </section>
@empty
    <div class="card card-body muted">Belum ada Keluaran yang dapat ditampilkan sesuai kewenangan akun. Administrator perlu meninjau relasi Penanggung Jawab hasil ekstraksi terlebih dahulu.</div>
@endforelse
</div>
@endsection

@push('scripts')
<script>
    function toggleAllDetails(open) {
        document.querySelectorAll('.tree-accordion').forEach((item) => { item.open = open; });
    }
</script>
@endpush
