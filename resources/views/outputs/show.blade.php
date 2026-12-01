@extends('layouts.app')

@section('title', 'Detail Keluaran')
@section('heading', 'Detail Keluaran')

@section('content')
@php
    $activity = $output->activity;
    $program = $activity->program;
    $responsible = $output->institutions->where('pivot.role', 'responsible');
    $related = $output->institutions->where('pivot.role', 'related');
@endphp
<div class="page-header">
    <a class="small" href="{{ route('monev') }}">← Kembali ke Monitoring &amp; Evaluasi</a>
    <h1 class="page-title" style="margin-top:8px">{{ $output->name }}</h1>
    <div class="card" style="margin-top:12px;padding:12px 16px;background:#FAFBFD">
        <div class="small muted" style="line-height:1.65">
            <strong>Strategi {{ $program->strategy->official_number }}:</strong> {{ $program->strategy->name }}
            @if($program->subStrategy)<br><strong>Sub Strategi:</strong> {{ $program->subStrategy->name }}@endif
            <br><strong>Program:</strong> {{ $program->name }}
            @if($activity->programTarget)<br><strong>Sasaran Program:</strong> {{ $activity->programTarget->name }}@endif
            <br><strong>Kegiatan {{ $activity->official_code }}:</strong> {{ $activity->name }}
        </div>
    </div>
</div>
<nav class="detail-tabs" aria-label="Detail Keluaran">
    <button class="detail-tab-btn active" type="button" onclick="switchDetailTab('tab-overview', this)">Overview</button>
    <button class="detail-tab-btn" type="button" onclick="switchDetailTab('tab-update', this)">Update Progress</button>
    <button class="detail-tab-btn" type="button" onclick="switchDetailTab('tab-bukti', this)">Bukti Dukung <span class="badge badge-neutral tabular-nums">{{ $reports->sum(fn($r) => $r->evidence->count()) }}</span></button>
    <button class="detail-tab-btn" type="button" onclick="switchDetailTab('tab-riwayat', this)">Riwayat <span class="badge badge-neutral tabular-nums">{{ $reports->count() }}</span></button>
    <button class="detail-tab-btn" type="button" onclick="switchDetailTab('tab-diskusi', this)">Diskusi <span class="badge badge-neutral tabular-nums">{{ $output->discussions->count() }}</span></button>
</nav>

<section id="tab-overview" class="detail-tab-content active">
    <div class="grid-2">
        <article class="card kpi-card kpi-blue"><div class="card-body" style="padding:0">
            <div class="muted small">Progres resmi terakhir yang ditetapkan admin</div>
            <div class="kpi-value" style="margin-top:8px">{{ $output->current_progress === null ? '—' : $output->current_progress.'%' }}</div>
            @if($output->current_progress !== null)
                <div class="progress-wrap" style="margin-top:10px;height:8px"><div class="progress-bar primary" style="width:{{ $output->current_progress }}%"></div></div>
            @endif
            @if($output->current_report)<div class="muted small" style="margin-top:8px">{{ $output->current_report->reportingPeriod->name }} {{ $output->current_report->reportingPeriod->year }} · {{ $output->current_report->execution_status }}</div>@endif
        </div></article>
        <article class="card kpi-card kpi-navy"><div class="card-body" style="padding:0">
            <div class="muted small">Target waktu penyelesaian (sesuai Perpres)</div>
            <div style="font-family:var(--font-display);font-size:22px;font-weight:800;margin:8px 0">{{ $output->target_completion ?? 'Tidak tercantum' }}</div>
            <div class="muted small">Target penyelesaian ini terpisah dari periode pelaporan yang dikelola administrator.</div>
        </div></article>
    </div>
    <section class="card" style="margin-top:18px">
        <div class="card-header"><h2 class="section-title" style="margin:0">Instansi dalam dokumen sumber</h2></div>
        <div class="card-body stack">
            <div>
                <strong class="small" style="text-transform:uppercase;letter-spacing:.04em;color:var(--text-secondary)">Penanggung Jawab</strong>
                <div class="inst-chips">
                    @forelse($responsible as $institution)
                        <span class="inst-chip inst-chip-pj">{{ $institution->name }}</span>
                    @empty
                        <span class="muted small">Belum dipetakan</span>
                    @endforelse
                </div>
            </div>
            <div>
                <strong class="small" style="text-transform:uppercase;letter-spacing:.04em;color:var(--text-secondary)">Instansi Terkait</strong>
                <div class="inst-chips">
                    @forelse($related as $institution)
                        <span class="inst-chip">{{ $institution->name }}</span>
                    @empty
                        <span class="muted small">Tidak tercantum pada hasil ekstraksi</span>
                    @endforelse
                </div>
            </div>
            <div class="notice notice-warning small">Laporan progres resmi hanya dikirim oleh Penanggung Jawab. Instansi Terkait tidak memberikan hak input progres, namun dapat mengikuti perkembangan, berdiskusi, dan mengunggah dokumen pendukung.</div>
            <div class="muted small" style="border-top:1px solid var(--border);padding-top:12px;line-height:1.55">Sumber: halaman PDF {{ $output->source_page }}. {{ $output->institution_source_text }}</div>
        </div>
    </section>
</section>

<section id="tab-update" class="detail-tab-content">
    <section class="card">
        <div class="card-header"><h2 class="section-title" style="margin:0">Pembaruan Progres</h2></div>
        <div class="card-body">
        @if(auth()->user()->isAdmin())
            <div class="notice">Admin Kemenko meninjau kontribusi PJ pada tab Riwayat dan menetapkan progres resmi setelah pemeriksaan.</div>
        @elseif(!$canSubmitReport)
            <div class="notice notice-warning">Akun ini tidak berwenang mengirim laporan untuk Keluaran ini. Hak pelaporan hanya dimiliki operator dari Penanggung Jawab.</div>
        @elseif($periods->isEmpty())
            <div class="notice notice-warning">Seluruh periode pelaporan terbuka untuk Keluaran ini sudah diajukan atau sedang ditutup sementara.</div>
        @else
            @if($changeRequest)<div class="notice notice-warning" style="margin-bottom:14px">Ada laporan sebelumnya yang memerlukan perbaikan. Catatan: {{ $changeRequest->review_note }}</div>@endif
            <form method="POST" enctype="multipart/form-data" action="{{ route('outputs.reports.store', $output) }}#tab-update" class="stack">
                @csrf
                <input type="hidden" name="_tab" value="tab-update">
                <div class="form-grid">
                    <div class="form-group">
                        <label class="form-label" for="reporting_period_id">Periode pelaporan bulanan</label>
                        <select class="form-control" id="reporting_period_id" name="reporting_period_id" required>
                            @foreach($periods as $period)
                                <option value="{{ $period->id }}" @selected(old('reporting_period_id', $draft?->reporting_period_id ?? $changeRequest?->reporting_period_id) == $period->id)>{{ $period->name }} {{ $period->year }}@if($schedules->get($period->id)?->due_at) · batas {{ $schedules->get($period->id)->due_at->format('d/m/Y H:i') }}@endif</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="form-label" for="progress_percentage">Progres (%)</label>
                        @php($initialProgress = old('progress_percentage', $draft?->progress_percentage ?? $changeRequest?->progress_percentage ?? $output->current_progress ?? 0))
                        <div class="row" style="gap:10px;align-items:center">
                            <input id="progress_percentage_range" type="range" min="0" max="100" step="1" value="{{ $initialProgress }}" style="flex:1;min-width:120px" aria-label="Slider progres">
                            <input class="form-control" style="width:92px" id="progress_percentage" name="progress_percentage" type="number" min="0" max="100" step="1" value="{{ $initialProgress }}" required>
                        </div>
                        <span class="form-hint">Nilai diisi operator dan tidak dihitung dari target waktu penyelesaian.</span>
                    </div>
                    <div class="form-group">
                        <label class="form-label" for="physical_realization">Realisasi fisik (opsional)</label>
                        <input class="form-control" id="physical_realization" name="physical_realization" type="number" min="0" step="0.001" value="{{ old('physical_realization', $draft?->physical_realization ?? $changeRequest?->physical_realization) }}">
                    </div>
                </div>
                <div class="form-group">
                    <label class="form-label" for="execution_status">Status pelaksanaan</label>
                    <select class="form-control" id="execution_status" name="execution_status" required>
                        @foreach(['Terlaksana', 'Belum Terlaksana', 'Tidak Terlaksana', 'Dalam Proses'] as $executionStatus)
                            <option value="{{ $executionStatus }}" @selected(old('execution_status', $draft?->execution_status ?? $changeRequest?->execution_status ?? 'Dalam Proses') === $executionStatus)>{{ $executionStatus }}</option>
                        @endforeach
                    </select>
                    <span class="form-hint">Status pelaksanaan berbeda dari status pemeriksaan laporan.</span>
                </div>
                <div class="form-group"><label class="form-label" for="achievement_summary">Uraian perkembangan</label><textarea class="form-control" id="achievement_summary" name="achievement_summary" rows="4" maxlength="10000" required>{{ old('achievement_summary', $draft?->achievement_summary ?? $changeRequest?->achievement_summary) }}</textarea><span class="form-hint">Wajib diisi pada setiap laporan.</span></div>
                <div class="form-grid form-grid-2">
                    <div class="form-group"><label class="form-label" for="obstacles">Hambatan</label><textarea class="form-control" id="obstacles" name="obstacles" rows="3">{{ old('obstacles', $draft?->obstacles ?? $changeRequest?->obstacles) }}</textarea></div>
                    <div class="form-group"><label class="form-label" for="follow_up">Tindak lanjut</label><textarea class="form-control" id="follow_up" name="follow_up" rows="3">{{ old('follow_up', $draft?->follow_up ?? $changeRequest?->follow_up) }}</textarea></div>
                </div>
                <div class="form-grid form-grid-2">
                    <div class="form-group">
                        <label class="form-label" for="inline-evidence">Lampirkan bukti dukung (opsional saat draf, wajib ada saat pengajuan final)</label>
                        <input class="form-control" id="inline-evidence" type="file" name="evidence" accept=".pdf,.docx,.xlsx,.zip,.jpg,.jpeg,.png">
                        <span class="form-hint">Batas 25 MB; PDF, DOCX, XLSX, ZIP, JPG, JPEG, PNG. Anda juga dapat mengelola beberapa berkas bukti pada tab Bukti Dukung.</span>
                    </div>
                    <div class="form-group">
                        <label class="form-label" for="inline-evidence-description">Keterangan bukti dukung (opsional)</label>
                        <input class="form-control" id="inline-evidence-description" type="text" name="evidence_description" maxlength="1000" value="{{ old('evidence_description') }}" placeholder="Contoh: Notulen rapat koordinasi / SK / foto dokumentasi">
                    </div>
                </div>
                <div class="row">
                    <button class="btn btn-secondary" type="submit" name="action" value="draft">Simpan Draf</button>
                    <button class="btn btn-outline" type="submit" name="action" value="internal_review">Ajukan ke Review Internal</button>
                    <button class="btn btn-primary" type="submit" name="action" value="submit">Tetapkan final & ajukan ke Admin Kemenko</button>
                </div>
            </form>
        @endif
        </div>
    </section>
</section>

<section id="tab-bukti" class="detail-tab-content">
    <section class="card">
        <div class="card-header"><h2 class="section-title" style="margin:0">Bukti Dukung</h2></div>
        <div class="card-body stack">
            @if($draft && $canSubmitReport)
                <form method="POST" enctype="multipart/form-data" action="{{ route('reports.evidence.store', $draft) }}#tab-bukti" class="stack">
                    @csrf
                    <input type="hidden" name="_tab" value="tab-bukti">
                    <div class="form-grid form-grid-2">
                        <div class="form-group">
                            <label class="form-label" for="bukti-file-draft">Berkas bukti dukung</label>
                            <input class="form-control" id="bukti-file-draft" type="file" name="evidence" accept=".pdf,.docx,.xlsx,.zip,.jpg,.jpeg,.png" required>
                        </div>
                        <div class="form-group">
                            <label class="form-label" for="bukti-desc-draft">Keterangan bukti dukung</label>
                            <input class="form-control" id="bukti-desc-draft" type="text" name="description" maxlength="1000" value="{{ old('description') }}" placeholder="Contoh: SK Tim / Notulen Rapat / Dokumentasi Kegiatan">
                        </div>
                    </div>
                    <div>
                        <button class="btn btn-primary" type="submit">Unggah ke Draf</button>
                    </div>
                </form>
                <p class="form-hint">Batas 25 MB; PDF, DOCX, XLSX, ZIP, JPG, JPEG, PNG. Bukti baru wajib diunggah untuk setiap pengiriman dan tidak dapat dihapus setelah dikirim.</p>
            @elseif($canSubmitReport && $periods->isNotEmpty())
                <form method="POST" enctype="multipart/form-data" action="{{ route('outputs.evidence.store', $output) }}#tab-bukti" class="stack">
                    @csrf
                    <input type="hidden" name="_tab" value="tab-bukti">
                    <div class="form-grid">
                        <div class="form-group">
                            <label class="form-label" for="bukti-period">Periode pelaporan</label>
                            <select class="form-control" id="bukti-period" name="reporting_period_id" required>
                                @foreach($periods as $period)
                                    <option value="{{ $period->id }}">{{ $period->name }} {{ $period->year }}@if($schedules->get($period->id)?->due_at) · batas {{ $schedules->get($period->id)->due_at->format('d/m/Y H:i') }}@endif</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="form-group">
                            <label class="form-label" for="bukti-file-new">Berkas bukti dukung</label>
                            <input class="form-control" id="bukti-file-new" type="file" name="evidence" accept=".pdf,.docx,.xlsx,.zip,.jpg,.jpeg,.png" required>
                        </div>
                        <div class="form-group">
                            <label class="form-label" for="bukti-desc-new">Keterangan bukti dukung</label>
                            <input class="form-control" id="bukti-desc-new" type="text" name="description" maxlength="1000" value="{{ old('description') }}" placeholder="Contoh: SK Tim / Notulen Rapat / Dokumentasi">
                        </div>
                    </div>
                    <div>
                        <button class="btn btn-primary" type="submit">Unggah Bukti Dukung</button>
                    </div>
                </form>
                <p class="form-hint">Batas 25 MB; PDF, DOCX, XLSX, ZIP, JPG, JPEG, PNG. Mengunggah bukti di sini akan otomatis menyiapkan draf laporan pada periode terpilih.</p>
            @elseif($canSubmitReport)
                <div class="notice notice-warning">Seluruh periode pelaporan terbuka untuk Keluaran ini sudah diajukan atau sedang ditutup sementara.</div>
            @elseif(auth()->user()->isOperator())
                <div class="notice small">Sebagai <strong>Instansi Terkait</strong>, Anda dapat meninjau bukti dukung dari Penanggung Jawab di bawah ini, serta menyampaikan masukan atau mengunggah dokumen pendukung pada tab <strong>Diskusi</strong> (atau melalui Review Internal pada tab <strong>Riwayat</strong>).</div>
            @endif
            @php($hasEvidence = $reports->contains(fn($report) => $report->evidence->isNotEmpty()))
            @if(!$hasEvidence)<p class="muted">Belum ada bukti dukung yang diunggah.</p>@endif
            @foreach($reports as $report)
                @if(auth()->user()->isAdmin() && in_array($report->status, ['draft', 'internal_review', 'changes_requested'], true))
                    <form method="POST" enctype="multipart/form-data" action="{{ route('reports.evidence.store', $report) }}#tab-bukti" class="stack" style="padding:12px;background:#F8FAFC;border:1px solid var(--border);border-radius:10px">
                        @csrf
                        <input type="hidden" name="_tab" value="tab-bukti">
                        <span class="small"><strong>{{ $report->institution?->name ?? 'PJ belum teridentifikasi' }}</strong> · kelola bukti draf/revisi</span>
                        <div class="form-grid form-grid-2">
                            <input class="form-control" type="file" name="evidence" accept=".pdf,.docx,.xlsx,.zip,.jpg,.jpeg,.png" required>
                            <input class="form-control" type="text" name="description" maxlength="1000" placeholder="Keterangan bukti dukung (opsional)">
                        </div>
                        <div><button class="btn btn-primary btn-sm" type="submit">Unggah bukti</button></div>
                    </form>
                @endif
                @foreach($report->evidence as $evidence)
                    @php($canPreview = $evidence->mime_type === 'application/pdf' || str_starts_with((string) $evidence->mime_type, 'image/'))
                    <div class="row spread" style="padding:10px 0;border-bottom:1px solid var(--border)">
                        <div>
                            <a href="{{ route('evidence.download', $evidence) }}">{{ $evidence->original_name }}</a>
                            @if($canPreview)
                                · <a class="small" href="{{ route('evidence.download', [$evidence, 'preview' => 1]) }}" target="_blank" rel="noopener">Pratinjau</a>
                            @endif
                            @if($evidence->description)
                                <div class="small" style="margin-top:3px;color:var(--text-primary)"><strong>Keterangan:</strong> {{ $evidence->description }}</div>
                            @endif
                            <div class="muted small" style="margin-top:2px">{{ $report->reportingPeriod->name }} {{ $report->reportingPeriod->year }} · {{ $report->institution?->name ?? 'PJ lama belum teridentifikasi' }} · {{ $evidence->uploader->name }} · {{ number_format($evidence->size_bytes / 1048576, 2) }} MB</div>
                        </div>
                        @if(in_array($report->status, ['draft', 'internal_review', 'changes_requested'], true) && $evidence->submission_id === null && ($evidence->uploaded_by === auth()->id() || auth()->user()->isAdmin()))
                            <form method="POST" action="{{ route('evidence.destroy', $evidence) }}#tab-bukti" onsubmit="return confirm('Hapus bukti pada draf ini?')">@csrf @method('DELETE')<input type="hidden" name="_tab" value="tab-bukti"><button class="btn btn-danger btn-sm">Hapus</button></form>
                        @endif
                    </div>
                @endforeach
            @endforeach
        </div>
    </section>
</section>

<section id="tab-riwayat" class="detail-tab-content">
    <section class="card">
        <div class="card-header"><h2 class="section-title" style="margin:0">Riwayat Perubahan</h2></div>
        <div class="card-body stack">
            @forelse($reports as $report)
                <article style="border-left:3px solid var(--accent-blue);padding:4px 0 12px 14px">
                    @php($reportStatusLabel = match($report->status) {
                        'submitted' => 'Diajukan ke Admin Kemenko',
                        'approved' => 'Disetujui',
                        'changes_requested' => 'Perlu Revisi',
                        'internal_review' => 'Menunggu Review Internal',
                        'draft' => 'Draf',
                        default => $report->status,
                    })
                    <div class="row spread">
                        <strong>{{ $report->reportingPeriod->name }} {{ $report->reportingPeriod->year }} · {{ $report->institution?->name ?? 'PJ lama belum teridentifikasi' }}</strong>
                        <span class="badge {{ $report->status === 'approved' ? 'badge-success' : (in_array($report->status, ['submitted', 'internal_review'], true) ? 'badge-info' : ($report->status === 'changes_requested' ? 'badge-warning' : 'badge-neutral')) }}">Status laporan: {{ $reportStatusLabel }}</span>
                    </div>
                    @if(in_array($report->status, ['draft', 'internal_review', 'changes_requested'], true))
                        <div class="notice small report-draft-summary">
                            <strong>{{ $report->status === 'internal_review' ? 'Menunggu review internal' : 'Draf kontribusi' }} · {{ $report->progress_percentage }}% · {{ $report->execution_status ?? 'Status belum diisi' }}</strong>
                            <p>{{ $report->achievement_summary }}</p>
                            @if($report->obstacles)<p><strong>Hambatan:</strong> {{ $report->obstacles }}</p>@endif
                            @if($report->follow_up)<p><strong>Tindak lanjut:</strong> {{ $report->follow_up }}</p>@endif
                        </div>
                    @endif
                    @forelse($report->submissions as $submission)
                        @php($submissionStatusLabel = match($submission->status) {
                            'submitted' => 'Menunggu pemeriksaan akhir Admin',
                            'approved' => 'Disetujui',
                            'changes_requested' => 'Perlu Revisi',
                            default => $submission->status,
                        })
                        <div style="padding:10px 0 6px 12px;margin:10px 0;border-left:2px solid var(--border)">
                            <div class="row spread">
                                <strong>Pengiriman #{{ $submission->submission_number }} · {{ $submission->submitted_at->format('d M Y H:i') }}</strong>
                                <span class="badge {{ $submission->status === 'approved' ? 'badge-success' : ($submission->status === 'submitted' ? 'badge-info' : 'badge-warning') }}">{{ $submissionStatusLabel }}</span>
                            </div>
                            <div class="muted small">Pengirim: {{ $submission->user->name }} · K/L: {{ $report->institution?->name ?? 'PJ lama belum teridentifikasi' }}@if($submission->reviewer) · Ditinjau {{ $submission->reviewer->name }} pada {{ $submission->reviewed_at?->format('d M Y H:i') }}@endif</div>
                            <p style="margin:8px 0"><strong>Progres:</strong> {{ $submission->progress_percentage }}% · <strong>Status pelaksanaan:</strong> {{ $submission->execution_status }}</p>
                            <p>{{ $submission->achievement_summary }}</p>
                            @if($submission->obstacles)<p class="small"><strong>Hambatan:</strong> {{ $submission->obstacles }}</p>@endif
                            @if($submission->follow_up)<p class="small"><strong>Tindak lanjut:</strong> {{ $submission->follow_up }}</p>@endif
                            @if($submission->review_note)<div class="notice notice-warning small" style="margin-top:8px">Keputusan admin: {{ $submission->review_note }}</div>@endif
                            <div class="small"><strong>Bukti pada pengiriman ini:</strong>
                                @forelse($submission->evidence as $evidence)
                                    <a href="{{ route('evidence.download', $evidence) }}">{{ $evidence->original_name }}</a>@if(!$loop->last), @endif
                                @empty
                                    Tidak ada bukti tercatat pada pengiriman ini.
                                @endforelse
                            </div>
                        </div>
                    @empty
                        <p class="muted small">Belum ada pengiriman laporan.</p>
                    @endforelse
                    @if(auth()->user()->isOperator())
                        <form method="POST" enctype="multipart/form-data" action="{{ route('reports.internal-review', $report) }}#tab-riwayat" class="stack internal-review-form">
                            @csrf
                            <input type="hidden" name="_tab" value="tab-riwayat">
                            <strong>Review internal PJ / Instansi Terkait</strong>
                            <div class="form-grid">
                                <label class="form-group"><span class="form-label">Hasil review</span>
                                    <select class="form-control" name="decision" required>
                                        <option value="reviewed">Sudah ditinjau</option>
                                        <option value="needs_changes">Perlu tindak lanjut internal</option>
                                    </select>
                                </label>
                                <label class="form-group"><span class="form-label">Dokumen pendukung (opsional)</span>
                                    <input class="form-control" type="file" name="document" accept=".pdf,.docx,.xlsx,.zip,.jpg,.jpeg,.png">
                                </label>
                            </div>
                            <label class="form-group"><span class="form-label">Komentar review</span>
                                <textarea class="form-control" name="review_note" rows="2" maxlength="10000" required></textarea>
                            </label>
                            <button class="btn btn-outline btn-sm" type="submit">Simpan review internal</button>
                        </form>
                    @endif
                    @foreach($internalReviewsByReport->get($report->id, collect()) as $internalReview)
                        <div class="notice small internal-review-entry">
                            <strong>Review internal · {{ $internalReview->user?->name ?? 'Pengguna' }}</strong>
                            · {{ $internalReview->created_at->format('d M Y H:i') }}
                            · {{ data_get($internalReview->after, 'decision') === 'needs_changes' ? 'Perlu tindak lanjut internal' : 'Sudah ditinjau' }}
                            <p>{{ data_get($internalReview->after, 'review_note') }}</p>
                            @if(data_get($internalReview->after, 'discussion_id'))
                                @php($reviewDiscussion = $output->discussions->firstWhere('id', data_get($internalReview->after, 'discussion_id')))
                                @if($reviewDiscussion?->path)
                                    <a href="{{ route('outputs.discussion.download', $reviewDiscussion) }}">{{ $reviewDiscussion->original_name }}</a>
                                @endif
                            @endif
                        </div>
                    @endforeach
                    @if(auth()->user()->isAdmin() && $report->status === 'submitted')
                        <div class="grid-2" style="margin-top:10px">
                            @foreach(['approve' => 'Setujui', 'request-changes' => 'Perlu Revisi'] as $decision => $label)
                                <form method="POST" action="{{ route('reports.review', [$report, $decision]) }}#tab-riwayat" class="stack">
                                    @csrf
                                    <input type="hidden" name="_tab" value="tab-riwayat">
                                    <label class="form-label">{{ $label }}
                                        @if($decision === 'request-changes')<textarea class="form-control" name="review_note" rows="2" required placeholder="Alasan perbaikan"></textarea>
                                        @else<textarea class="form-control" name="review_note" rows="2" placeholder="Catatan (opsional)"></textarea>@endif
                                    </label>
                                    <button class="btn {{ $decision === 'approve' ? 'btn-success' : 'btn-secondary' }} btn-sm">{{ $label }}</button>
                                </form>
                            @endforeach
                        </div>
                    @endif
                    @if(in_array($report->status, ['draft', 'internal_review', 'changes_requested'], true))
                        <p class="small"><strong>Revisi ke:</strong> {{ $report->revision_count }} · <strong>Status pelaksanaan terakhir:</strong> {{ $report->execution_status ?? 'Belum diisi' }}</p>
                        @if($report->review_note)<div class="notice notice-warning small">Catatan admin: {{ $report->review_note }}</div>@endif
                    @endif
                </article>
            @empty
                <p class="muted">Belum ada riwayat pembaruan.</p>
            @endforelse
            @if(auth()->user()->isAdmin())
                <h3 class="section-title" style="margin:8px 0 0">Penetapan Progres Resmi Keluaran</h3>
                <p class="muted small">Tinjau seluruh kontribusi PJ yang telah dikirim, lalu tetapkan satu nilai resmi secara manual. Nilai antar-PJ tidak dijumlahkan atau dirata-ratakan.</p>
                @forelse($officialReviewPeriods as $period)
                    @php($official = $officialProgressByPeriod->get($period->id))
                    @php($pendingOtherPjs = $pendingOtherPjByPeriod->get($period->id, collect()))
                    <article class="card" style="padding:14px">
                        <div class="row spread">
                            <strong>{{ $period->name }} {{ $period->year }}</strong>
                            @if($official)
                                <span class="badge badge-success">Progres resmi: {{ $official->progress_percentage }}% · {{ $official->execution_status }}</span>
                            @else
                                <span class="badge badge-warning">Belum ditetapkan</span>
                            @endif
                        </div>
                        @if($pendingOtherPjs->isNotEmpty())
                            <div class="notice notice-warning small" style="margin-top:8px">
                                Masih ada {{ $pendingOtherPjs->count() }} Penanggung Jawab lain yang kontribusinya belum disetujui pada periode ini: <strong>{{ $pendingOtherPjs->pluck('name')->implode(', ') }}</strong>. Anda tetap dapat menunggu kontribusi mereka atau menetapkan progres resmi berdasarkan kontribusi yang sudah disetujui.
                            </div>
                        @endif
                        @if($official)
                            <p class="small">{{ $official->decision_note }}<br><span class="muted">Ditetapkan {{ $official->decider?->name ?? 'admin sebelumnya' }} pada {{ $official->decided_at?->format('d M Y H:i') ?? 'waktu tidak tercatat' }}</span></p>
                        @endif
                        <form method="POST" action="{{ route('outputs.official-progress.store', [$output, $period]) }}#tab-riwayat" class="stack">
                            @csrf
                            <input type="hidden" name="_tab" value="tab-riwayat">
                            <div class="form-grid">
                                <label class="form-group"><span class="form-label">Progres resmi (%)</span>
                                    <input class="form-control" type="number" name="progress_percentage" min="0" max="100" step="1" value="{{ old('progress_percentage', $official?->progress_percentage) }}" required>
                                </label>
                                <label class="form-group"><span class="form-label">Status pelaksanaan resmi</span>
                                    <select class="form-control" name="execution_status" required>
                                        @foreach(['Terlaksana', 'Belum Terlaksana', 'Tidak Terlaksana', 'Dalam Proses'] as $executionStatus)
                                            <option value="{{ $executionStatus }}" @selected(old('execution_status', $official?->execution_status ?? 'Dalam Proses') === $executionStatus)>{{ $executionStatus }}</option>
                                        @endforeach
                                    </select>
                                </label>
                            </div>
                            <label class="form-group"><span class="form-label">Kontribusi rujukan (opsional)</span>
                                <select class="form-control" name="source_report_id">
                                    <option value="">Tidak menunjuk satu kontribusi tertentu</option>
                                    @foreach($approvedReportsByPeriod->get($period->id, collect()) as $approvedReport)
                                        <option value="{{ $approvedReport->id }}" @selected((string) old('source_report_id', $official?->source_report_id) === (string) $approvedReport->id)>{{ $approvedReport->institution?->name ?? 'PJ belum teridentifikasi' }} · {{ $approvedReport->progress_percentage }}%</option>
                                    @endforeach
                                </select>
                            </label>
                            <label class="form-group"><span class="form-label">Dasar keputusan admin</span>
                                <textarea class="form-control" name="decision_note" rows="3" maxlength="10000" required>{{ old('decision_note', $official?->decision_note) }}</textarea>
                            </label>
                            <button class="btn btn-primary btn-sm" type="submit">{{ $official ? 'Perbarui progres resmi' : 'Tetapkan progres resmi' }}</button>
                        </form>
                    </article>
                @empty
                    <p class="muted small">Belum ada periode yang siap ditetapkan. Setujui kontribusi yang telah dikirim dan selesaikan pemeriksaan yang masih menunggu.</p>
                @endforelse
            @endif
            @if($auditEvents->isNotEmpty())
                <h3 class="section-title" style="margin:8px 0 0">Jejak Aktivitas</h3>
                @foreach($auditEvents as $event)
                    @php($beforeProgress = data_get($event->before, 'progress_percentage'))
                    @php($afterProgress = data_get($event->after, 'progress_percentage'))
                    <div class="small" style="padding:8px 0;border-bottom:1px solid var(--border)">
                        <strong>{{ $event->event_label }}</strong>
                        · {{ $event->user?->name ?? 'Pengguna tidak tersedia' }}
                        · {{ $event->created_at->format('d M Y H:i') }}
                        @if($event->event === 'report.official_progress_decided')
                            <div>Progres resmi: {{ $beforeProgress === null ? '—' : $beforeProgress.'%' }} → {{ $afterProgress }}% · Status: {{ data_get($event->before, 'execution_status', '—') }} → {{ data_get($event->after, 'execution_status') }}</div>
                            <div>Dasar keputusan: {{ data_get($event->after, 'decision_note') }}</div>
                        @elseif($afterProgress !== null)
                            <span class="muted"> · {{ $beforeProgress === null ? '—' : $beforeProgress.'%' }} → {{ $afterProgress }}%</span>
                        @endif
                    </div>
                @endforeach
            @endif
        </div>
    </section>
</section>

<section id="tab-diskusi" class="detail-tab-content">
    <section class="card">
        <div class="card-header"><h2 class="section-title" style="margin:0">Diskusi Internal Keluaran</h2></div>
        <div class="card-body stack">
            <p class="muted small">Ruang komunikasi internal untuk Admin Kemenko, Penanggung Jawab, dan Instansi Terkait yang tercantum pada Keluaran ini.</p>
            @if(auth()->user()->isAdmin() || auth()->user()->isOperator())
            <form method="POST" enctype="multipart/form-data" action="{{ route('outputs.discussion.store', $output) }}#tab-diskusi" class="stack">
                @csrf
                <input type="hidden" name="_tab" value="tab-diskusi">
                <div class="form-group">
                    <label class="form-label" for="discussion-message">Komentar atau masukan</label>
                    <textarea class="form-control" id="discussion-message" name="message" rows="3" maxlength="10000">{{ old('message') }}</textarea>
                </div>
                <div class="row">
                    <input class="form-control" style="max-width:380px" type="file" name="document" accept=".pdf,.docx,.xlsx,.zip,.jpg,.jpeg,.png">
                    <button class="btn btn-primary" type="submit">Kirim komentar / dokumen</button>
                </div>
                <span class="form-hint">Minimal isi komentar atau lampirkan dokumen. Maksimal 25 MB; PDF, DOCX, XLSX, ZIP, JPG, JPEG, PNG.</span>
            </form>
            @endif
            <div class="stack">
                @forelse($output->discussions->sortBy('created_at') as $discussion)
                    @php($canPreviewDiscussion = $discussion->mime_type === 'application/pdf' || str_starts_with((string) $discussion->mime_type, 'image/'))
                    <article class="discussion-entry">
                        <div class="row spread">
                            <strong>{{ $discussion->user->name }}</strong>
                            <div class="row" style="gap:8px">
                                <span class="muted small">{{ $discussion->created_at->format('d M Y H:i') }}</span>
                                @if(auth()->user()->isAdmin() || (int) $discussion->user_id === (int) auth()->id())
                                    <form method="POST" action="{{ route('outputs.discussion.destroy', $discussion) }}#tab-diskusi" onsubmit="return confirm('Hapus komentar diskusi ini?')">
                                        @csrf
                                        @method('DELETE')
                                        <input type="hidden" name="_tab" value="tab-diskusi">
                                        <button class="btn btn-outline btn-sm" type="submit">Hapus</button>
                                    </form>
                                @endif
                            </div>
                        </div>
                        @if($discussion->message)<p class="discussion-message">{{ $discussion->message }}</p>@endif
                        @if($discussion->path)
                            <a class="small" href="{{ route('outputs.discussion.download', $discussion) }}">{{ $discussion->original_name }}</a>
                            @if($canPreviewDiscussion)
                                · <a class="small" href="{{ route('outputs.discussion.download', [$discussion, 'preview' => 1]) }}" target="_blank" rel="noopener">Pratinjau</a>
                            @endif
                            <span class="muted small"> · {{ number_format($discussion->size_bytes / 1048576, 2) }} MB</span>
                        @endif
                    </article>
                @empty
                    <p class="muted">Belum ada komentar atau dokumen diskusi.</p>
                @endforelse
            </div>
        </div>
    </section>
</section>
@endsection

@push('scripts')
<script>
    function switchDetailTab(tabId, button) {
        document.querySelectorAll('.detail-tab-content').forEach((panel) => panel.classList.toggle('active', panel.id === tabId));
        document.querySelectorAll('.detail-tab-btn').forEach((tab) => tab.classList.toggle('active', tab === button));
    }

    const activeTabFromServer = @json(session('active_tab') ?? old('_tab'));
    const requestedTab = activeTabFromServer || (window.location.hash ? window.location.hash.slice(1) : '');
    if (['tab-update', 'tab-bukti', 'tab-riwayat', 'tab-diskusi'].includes(requestedTab)) {
        const target = document.getElementById(requestedTab);
        const matchingButton = Array.from(document.querySelectorAll('.detail-tab-btn')).find((tab) => tab.getAttribute('onclick').includes(requestedTab));
        if (target && matchingButton) switchDetailTab(target.id, matchingButton);
    }

    const progressRange = document.getElementById('progress_percentage_range');
    const progressNumber = document.getElementById('progress_percentage');
    if (progressRange && progressNumber) {
        progressRange.addEventListener('input', () => { progressNumber.value = progressRange.value; });
        progressNumber.addEventListener('input', () => {
            const val = Math.max(0, Math.min(100, Number(progressNumber.value || 0)));
            progressRange.value = String(val);
        });
    }
</script>
@endpush
