@extends('layouts.app')

@section('title', 'Monitoring & Evaluasi')
@section('heading', 'Monitoring & Evaluasi')

@section('content')
<div class="page-header">
    <h1 class="page-title">Rencana Aksi dan Pemantauan</h1>
    <p class="page-subtitle">Hierarki resmi: Strategi → Sub Strategi (jika tercantum) → Program → Sasaran Program → Kegiatan → Keluaran.</p>
</div>
<section class="card" style="margin-bottom:18px">
    <div class="card-body row spread">
        <div><strong>Data master Perpres</strong><div class="muted small">Target waktu penyelesaian adalah informasi master, bukan periode pelaporan.</div></div>
        <form method="GET" action="{{ route('monev') }}" class="row">
            <input class="form-control" style="width:min(280px,65vw)" name="q" value="{{ request('q') }}" placeholder="Cari strategi, program, keluaran...">
            <select class="form-control" name="strategy" style="width:190px">
                <option value="">Semua Strategi</option>
                @foreach($strategyOptions as $option)<option value="{{ $option->id }}" @selected((string) request('strategy') === (string) $option->id)>Strategi {{ $option->official_number }}</option>@endforeach
            </select>
            <select class="form-control" name="responsible_institution" style="width:210px" aria-label="Filter Instansi Penanggung Jawab">
                <option value="">Semua Instansi PJ</option>
                @foreach($responsibleInstitutionOptions as $option)<option value="{{ $option->id }}" @selected((string) request('responsible_institution') === (string) $option->id)>{{ $option->name }}</option>@endforeach
            </select>
            <select class="form-control" name="related_institution" style="width:210px" aria-label="Filter Instansi Terkait">
                <option value="">Semua Instansi Terkait</option>
                @foreach($relatedInstitutionOptions as $option)<option value="{{ $option->id }}" @selected((string) request('related_institution') === (string) $option->id)>{{ $option->name }}</option>@endforeach
            </select>
            <select class="form-control" name="status" style="width:180px">
                <option value="">Semua status</option>
                <option value="completed" @selected(request('status') === 'completed')>Progres 100%</option>
                <option value="in-progress" @selected(request('status') === 'in-progress')>Progres 1–99%</option>
                <option value="zero" @selected(request('status') === 'zero')>Progres 0%</option>
                <option value="unreported" @selected(request('status') === 'unreported')>Belum ada laporan disetujui</option>
            </select>
            <button class="btn btn-primary" type="submit">Terapkan</button>
            @if(request()->hasAny(['q','strategy','responsible_institution','related_institution','status']))<a class="btn btn-outline" href="{{ route('monev') }}">Reset</a>@endif
        </form>
    </div>
</section>
<div class="row spread" style="margin-bottom:12px">
    <span class="muted small">{{ $resultsCount }} Keluaran sesuai pencarian dan filter.</span>
    <div class="row"><button class="btn btn-outline btn-sm" type="button" onclick="toggleAllDetails(true)">Expand All</button><button class="btn btn-outline btn-sm" type="button" onclick="toggleAllDetails(false)">Collapse All</button></div>
</div>

<div class="content-stack">
@forelse($tree as $strategyNode)
    @php($strategy = $strategyNode['strategy'])
    <section class="card">
        <div class="card-header">
            <div class="row spread">
                <div><span class="badge badge-primary">Strategi {{ $strategy->official_number }}</span><strong style="margin-left:8px">{{ $strategy->name }}</strong></div>
                <span class="muted small">{{ collect($strategyNode['programs'])->sum(fn($p) => collect($p['targets'])->sum(fn($t) => collect($t['activities'])->sum(fn($a) => count($a['outputs'])))) }} keluaran ditampilkan</span>
            </div>
        </div>
        <div class="card-body">
        @foreach($strategyNode['programs'] as $programNode)
            @php($program = $programNode['program'])
            <details class="tree-level tree-accordion" open>
                <summary class="tree-toggle">Program · {{ $program->name }}</summary>
                <div class="tree-content">
                    @if($program->subStrategy)<div class="notice small">Sub Strategi: {{ $program->subStrategy->name }}</div>@endif
                    @foreach($programNode['targets'] as $targetNode)
                        @php($target = $targetNode['target'])
                        <details class="tree-level tree-accordion" open>
                            <summary class="tree-toggle">Sasaran Program · {{ $target?->name ?? 'Sasaran tidak teridentifikasi pada ekstraksi' }}</summary>
                            <div class="tree-content">
                            @foreach($targetNode['activities'] as $activityNode)
                                @php($activity = $activityNode['activity'])
                                <details class="tree-level tree-accordion">
                                    <summary class="tree-toggle">Kegiatan {{ $activity->official_code }} · {{ $activity->name }}</summary>
                                    <div class="tree-content table-wrap">
                                        <table class="data-table">
                                            <thead><tr><th>Keluaran</th><th>Instansi Penanggung Jawab</th><th>Target waktu penyelesaian</th><th>Progres disetujui</th><th></th></tr></thead>
                                            <tbody>
                                            @foreach($activityNode['outputs'] as $output)
                                                @php($responsible = $output->institutions->where('pivot.role', 'responsible'))
                                                @php($progress = $output->current_progress)
                                                <tr>
                                                    <td>{{ $output->name }}</td>
                                                    <td>{{ $responsible->pluck('name')->join(', ') ?: 'Belum dipetakan' }}</td>
                                                    <td>{{ $output->target_completion ?? 'Tidak tercantum' }}</td>
                                                    <td>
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
