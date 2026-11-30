<?php

namespace App\Http\Controllers;

use App\Models\AuditEvent;
use App\Models\Output;
use App\Models\OutputDiscussion;
use App\Models\OutputReportingSchedule;
use App\Models\ProgressReport;
use App\Models\ProgressReportSubmission;
use App\Models\ReportingPeriod;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class ProgressReportController extends Controller
{
    public function store(Request $request, Output $output): RedirectResponse
    {
        Gate::authorize('update', $output);
        abort_unless(auth()->user()->isOperator(), 403, 'Hanya operator Penanggung Jawab yang dapat mengirim laporan.');

        $data = $request->validate([
            'reporting_period_id' => ['required', 'integer', 'exists:reporting_periods,id'],
            'progress_percentage' => ['required', 'integer', 'between:0,100'],
            'execution_status' => ['required', 'in:Terlaksana,Belum Terlaksana,Tidak Terlaksana,Dalam Proses'],
            'physical_realization' => ['nullable', 'numeric', 'min:0'],
            'achievement_summary' => ['required', 'string', 'max:10000'],
            'obstacles' => ['nullable', 'string', 'max:10000'],
            'follow_up' => ['nullable', 'string', 'max:10000'],
            'action' => ['required', 'in:draft,internal_review,submit'],
            'evidence' => ['nullable', 'file', 'mimes:pdf,docx,xlsx,zip,jpg,jpeg,png', 'max:25600'],
            'evidence_description' => ['nullable', 'string', 'max:1000'],
        ]);

        $period = ReportingPeriod::findOrFail($data['reporting_period_id']);
        abort_unless($period->status === 'open' && $period->month !== null, 403, 'Periode bulanan tidak sedang dibuka.');
        $schedule = OutputReportingSchedule::query()
            ->where('output_id', $output->id)
            ->where('reporting_period_id', $period->id)
            ->first();
        abort_unless($schedule && $schedule->due_at, 403, 'Deadline Keluaran ini belum diatur administrator.');

        $institutionId = auth()->user()->institution_id;
        $uploadedFile = $request->file('evidence');
        $uploadedPath = null;

        try {
            if ($uploadedFile) {
                $uploadedPath = $uploadedFile->store('renaksi-evidence', 'local');
                abort_unless($uploadedPath, 500, 'Bukti dukung gagal disimpan.');
            }

            DB::transaction(function () use ($data, $output, $period, $schedule, $institutionId, $uploadedFile, $uploadedPath): void {
                $report = ProgressReport::query()
                    ->where('output_id', $output->id)
                    ->where('reporting_period_id', $period->id)
                    ->where('institution_id', $institutionId)
                    ->lockForUpdate()
                    ->first();

                $isRevision = $report?->status === 'changes_requested'
                    || ($report?->status === 'internal_review' && $report->submissions()->exists());
                $deadline = $isRevision ? $schedule->revision_deadline_at : $schedule->due_at;
                abort_unless($deadline && now()->lte($deadline), 403, 'Batas waktu pelaporan atau revisi telah lewat.');
                abort_if($report && in_array($report->status, ['submitted', 'approved'], true), 409,
                    'Laporan sudah dikirim dan sedang ditinjau atau telah disetujui.');
                abort_if($isRevision && $report->revision_count >= $schedule->max_revisions, 409,
                    'Batas maksimal revisi laporan telah tercapai.');

                $report ??= new ProgressReport([
                    'output_id' => $output->id,
                    'reporting_period_id' => $period->id,
                    'institution_id' => $institutionId,
                    'user_id' => auth()->id(),
                ]);
                $before = $report->exists ? $report->only([
                    'progress_percentage',
                    'execution_status',
                    'physical_realization',
                    'achievement_summary',
                    'obstacles',
                    'follow_up',
                    'institution_id',
                    'status',
                    'review_note',
                ]) : null;
                $report->fill([
                    'progress_percentage' => $data['progress_percentage'],
                    'execution_status' => $data['execution_status'],
                    'physical_realization' => $data['physical_realization'] ?? null,
                    'achievement_summary' => $data['achievement_summary'] ?? null,
                    'obstacles' => $data['obstacles'] ?? null,
                    'follow_up' => $data['follow_up'] ?? null,
                    'status' => match ($data['action']) {
                        'submit' => 'submitted',
                        'internal_review' => 'internal_review',
                        default => $isRevision ? 'changes_requested' : 'draft',
                    },
                ]);
                $report->save();

                if ($uploadedFile && $uploadedPath) {
                    $evidenceDescription = isset($data['evidence_description']) ? trim((string) $data['evidence_description']) : null;
                    if ($evidenceDescription === '') {
                        $evidenceDescription = null;
                    }
                    $evidence = $report->evidence()->create([
                        'submission_id' => null,
                        'uploaded_by' => auth()->id(),
                        'original_name' => $uploadedFile->getClientOriginalName(),
                        'description' => $evidenceDescription,
                        'disk' => 'local',
                        'path' => $uploadedPath,
                        'mime_type' => $uploadedFile->getMimeType() ?: 'application/octet-stream',
                        'size_bytes' => $uploadedFile->getSize(),
                    ]);
                    AuditEvent::create([
                        'user_id' => auth()->id(),
                        'event' => 'evidence.uploaded',
                        'subject_type' => \App\Models\SupportingEvidence::class,
                        'subject_id' => $evidence->id,
                        'after' => array_filter([
                            'progress_report_id' => $report->id,
                            'original_name' => $evidence->original_name,
                            'description' => $evidenceDescription,
                        ], fn ($v) => $v !== null),
                    ]);
                }

                if ($data['action'] === 'submit') {
                    if (! $report->evidence()->whereNull('submission_id')->exists()) {
                        throw ValidationException::withMessages([
                            'evidence' => 'Unggah bukti dukung terbaru sebelum mengirim laporan.',
                        ]);
                    }
                    $report->submitted_at = now();
                    if ($isRevision) {
                        $report->revision_count++;
                    }
                    $report->save();

                    $submission = ProgressReportSubmission::create([
                        'progress_report_id' => $report->id,
                        'submission_number' => $report->submissions()->count() + 1,
                        'user_id' => auth()->id(),
                        'progress_percentage' => $report->progress_percentage,
                        'execution_status' => $report->execution_status,
                        'achievement_summary' => $report->achievement_summary,
                        'obstacles' => $report->obstacles,
                        'follow_up' => $report->follow_up,
                        'status' => 'submitted',
                        'submitted_at' => now(),
                    ]);
                    $report->evidence()->whereNull('submission_id')->update(['submission_id' => $submission->id]);
                }

                AuditEvent::create([
                    'user_id' => auth()->id(),
                    'event' => match ($data['action']) {
                        'submit' => 'report.submitted',
                        'internal_review' => 'report.internal_review_requested',
                        default => 'report.draft_saved',
                    },
                    'subject_type' => ProgressReport::class,
                    'subject_id' => $report->id,
                    'before' => $before,
                    'after' => $report->only([
                        'progress_percentage',
                        'execution_status',
                        'physical_realization',
                        'achievement_summary',
                        'obstacles',
                        'follow_up',
                        'status',
                    ]),
                ]);
            });
        } catch (\Throwable $e) {
            if ($uploadedPath) {
                Storage::disk('local')->delete($uploadedPath);
            }
            throw $e;
        }

        return back()
            ->with('status', match ($data['action']) {
                'submit' => 'Laporan dikirim untuk ditinjau.',
                'internal_review' => 'Kontribusi diajukan ke review internal bersama Instansi Terkait.',
                default => 'Draf laporan tersimpan.',
            })
            ->with('active_tab', 'tab-update');
    }

    public function review(Request $request, ProgressReport $report, string $decision): RedirectResponse
    {
        abort_unless(auth()->user()->isAdmin(), 403);
        abort_unless(in_array($decision, ['approve', 'request-changes'], true), 404);
        $data = $request->validate([
            'review_note' => [$decision === 'request-changes' ? 'required' : 'nullable', 'string', 'max:10000'],
        ]);

        DB::transaction(function () use ($report, $decision, $data): void {
            $report = ProgressReport::query()->lockForUpdate()->findOrFail($report->id);
            abort_unless($report->status === 'submitted', 409, 'Laporan ini tidak sedang menunggu peninjauan.');
            if ($decision === 'request-changes') {
                $schedule = OutputReportingSchedule::query()
                    ->where('output_id', $report->output_id)
                    ->where('reporting_period_id', $report->reporting_period_id)
                    ->first();
                abort_unless(
                    $schedule
                    && $report->revision_count < $schedule->max_revisions
                    && $schedule->revision_deadline_at
                    && now()->lte($schedule->revision_deadline_at),
                    409,
                    'Batas revisi belum diatur, sudah tercapai, atau telah lewat.'
                );
            }
            $submission = ProgressReportSubmission::query()
                ->where('progress_report_id', $report->id)
                ->orderByDesc('submission_number')
                ->lockForUpdate()
                ->firstOrFail();
            $before = ['status' => $report->status, 'review_note' => $report->review_note];
            $submission->update([
                'status' => $decision === 'approve' ? 'approved' : 'changes_requested',
                'reviewed_by' => auth()->id(),
                'review_note' => $data['review_note'] ?? null,
                'reviewed_at' => now(),
            ]);
            $report->update([
                'status' => $decision === 'approve' ? 'approved' : 'changes_requested',
                'reviewed_by' => auth()->id(),
                'review_note' => $data['review_note'] ?? null,
                'reviewed_at' => now(),
            ]);

            AuditEvent::create([
                'user_id' => auth()->id(),
                'event' => $decision === 'approve' ? 'report.approved' : 'report.changes_requested',
                'subject_type' => ProgressReport::class,
                'subject_id' => $report->id,
                'before' => $before,
                'after' => ['status' => $report->status, 'review_note' => $report->review_note],
            ]);
        });

        return back()
            ->with('status', 'Keputusan peninjauan tersimpan.')
            ->with('active_tab', 'tab-riwayat');
    }

    public function internalReview(Request $request, ProgressReport $report): RedirectResponse
    {
        abort_unless($request->user()->isOperator(), 403, 'Review internal hanya dapat dilakukan operator PJ atau Instansi Terkait.');
        Gate::authorize('participateInDiscussion', $report->output);

        $data = $request->validate([
            'decision' => ['required', 'in:reviewed,needs_changes'],
            'review_note' => ['required', 'string', 'max:10000'],
            'document' => ['nullable', 'file', 'mimes:pdf,docx,xlsx,zip,jpg,jpeg,png', 'max:25600'],
        ]);

        $file = $request->file('document');
        $path = $file?->store('output-discussions', 'local');
        abort_if($file && ! $path, 500, 'Dokumen review internal gagal disimpan.');
        $userId = (int) $request->user()->getKey();
        $outputId = (int) $report->output_id;
        $reportId = (int) $report->getKey();
        $reportContext = sprintf(
            '%s %s · %s',
            $report->reportingPeriod->name,
            $report->reportingPeriod->year,
            $report->institution?->name ?? 'PJ belum teridentifikasi',
        );

        try {
            DB::transaction(function () use ($data, $file, $outputId, $path, $reportContext, $reportId, $userId): void {
                $discussion = OutputDiscussion::create([
                    'output_id' => $outputId,
                    'user_id' => $userId,
                    'message' => 'Review internal · '.$reportContext.' · '
                        .($data['decision'] === 'reviewed' ? 'Ditinjau' : 'Perlu tindak lanjut')
                        ."\n".$data['review_note'],
                    'original_name' => $file?->getClientOriginalName(),
                    'disk' => $file ? 'local' : null,
                    'path' => $path,
                    'mime_type' => $file?->getMimeType(),
                    'size_bytes' => $file?->getSize(),
                ]);

                AuditEvent::create([
                    'user_id' => $userId,
                    'event' => 'report.internal_reviewed',
                    'subject_type' => ProgressReport::class,
                    'subject_id' => $reportId,
                    'after' => [
                        'decision' => $data['decision'],
                        'review_note' => $data['review_note'],
                        'institution_id' => auth()->user()->institution_id,
                        'discussion_id' => $discussion->id,
                        'document_attached' => $file !== null,
                    ],
                ]);
            });
        } catch (\Throwable $e) {
            if ($path) {
                Storage::disk('local')->delete($path);
            }
            throw $e;
        }

        return back()
            ->with('status', 'Review internal dan catatan tersimpan. Keputusan ini tidak menggantikan pemeriksaan Admin Kemenko.')
            ->with('active_tab', 'tab-riwayat');
    }
}
