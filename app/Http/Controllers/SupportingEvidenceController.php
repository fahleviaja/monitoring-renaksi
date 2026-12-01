<?php

namespace App\Http\Controllers;

use App\Models\AuditEvent;
use App\Models\Output;
use App\Models\OutputReportingSchedule;
use App\Models\ProgressReport;
use App\Models\ReportingPeriod;
use App\Models\SupportingEvidence;
use Illuminate\Filesystem\FilesystemAdapter;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\StreamedResponse;

class SupportingEvidenceController extends Controller
{
    public function store(Request $request, ProgressReport $report): RedirectResponse
    {
        Gate::authorize('update', $report->output);
        abort_unless(
            auth()->user()->isAdmin()
                || (int) $report->institution_id === (int) auth()->user()->institution_id,
            403
        );
        abort_unless(
            in_array($report->status, ['draft', 'internal_review', 'changes_requested'], true),
            403
        );
        $isRevision = $report->status === 'changes_requested'
            || ($report->status === 'internal_review' && $report->submissions()->exists());
        $this->assertWithinSchedule($report->output_id, $report->reporting_period_id, $isRevision);

        $data = $request->validate([
            'evidence' => ['required', 'file', 'mimes:pdf,docx,xlsx,zip,jpg,jpeg,png', 'max:25600'],
            'description' => ['nullable', 'string', 'max:1000'],
        ]);

        $this->persistEvidence($data['evidence'], $report, $data['description'] ?? null);

        return back()
            ->with('status', 'Bukti dukung berhasil diunggah.')
            ->with('active_tab', 'tab-bukti');
    }

    public function storeForOutput(Request $request, Output $output): RedirectResponse
    {
        Gate::authorize('update', $output);
        abort_unless(auth()->user()->isOperator(), 403, 'Hanya operator Penanggung Jawab yang dapat mengunggah bukti dukung.');

        $data = $request->validate([
            'reporting_period_id' => ['required', 'integer', 'exists:reporting_periods,id'],
            'evidence' => ['required', 'file', 'mimes:pdf,docx,xlsx,zip,jpg,jpeg,png', 'max:25600'],
            'description' => ['nullable', 'string', 'max:1000'],
        ]);

        $period = ReportingPeriod::findOrFail($data['reporting_period_id']);
        abort_unless($period->status === 'open' && $period->month !== null, 403, 'Periode bulanan tidak sedang dibuka.');

        $institutionId = (int) auth()->user()->institution_id;
        $report = DB::transaction(function () use ($output, $period, $institutionId): ProgressReport {
            $existing = ProgressReport::query()
                ->where('output_id', $output->id)
                ->where('reporting_period_id', $period->id)
                ->where('institution_id', $institutionId)
                ->lockForUpdate()
                ->first();

            $isRevision = $existing?->status === 'changes_requested'
                || ($existing?->status === 'internal_review' && $existing->submissions()->exists());
            $schedule = $this->assertWithinSchedule($output->id, $period->id, $isRevision);

            if ($existing) {
                abort_if(
                    in_array($existing->status, ['submitted', 'approved'], true),
                    409,
                    'Laporan pada periode ini sudah diajukan atau disetujui.'
                );
                abort_if(
                    $isRevision && $schedule && $existing->revision_count >= $schedule->max_revisions,
                    409,
                    'Batas maksimal revisi laporan telah tercapai.'
                );

                return $existing;
            }

            return ProgressReport::create([
                'output_id' => $output->id,
                'reporting_period_id' => $period->id,
                'institution_id' => $institutionId,
                'user_id' => auth()->id(),
                'progress_percentage' => 0,
                'execution_status' => 'Dalam Proses',
                'status' => 'draft',
            ]);
        });

        $this->persistEvidence($data['evidence'], $report, $data['description'] ?? null);

        return back()
            ->with('status', 'Bukti dukung berhasil diunggah ke draf periode terpilih.')
            ->with('active_tab', 'tab-bukti');
    }

    private function assertWithinSchedule(int $outputId, int $periodId, bool $isRevision): ?OutputReportingSchedule
    {
        $schedule = OutputReportingSchedule::query()
            ->where('output_id', $outputId)
            ->where('reporting_period_id', $periodId)
            ->first();

        if (! $schedule) {
            return null;
        }

        $deadline = $isRevision
            ? $schedule->revision_deadline_at
            : $schedule->due_at;

        if (! $deadline || now()->gt($deadline)) {
            throw ValidationException::withMessages([
                'evidence' => 'Batas waktu pelaporan atau revisi telah lewat.',
            ]);
        }

        return $schedule;
    }

    private function persistEvidence(UploadedFile $file, ProgressReport $report, ?string $description): void
    {
        $path = $file->store('renaksi-evidence', 'local');
        abort_unless($path, 500, 'Bukti dukung gagal disimpan.');

        $cleanDescription = $description !== null ? trim($description) : null;
        if ($cleanDescription === '') {
            $cleanDescription = null;
        }

        try {
            DB::transaction(function () use ($file, $path, $report, $cleanDescription): void {
                $evidence = $report->evidence()->create([
                    'submission_id' => null,
                    'uploaded_by' => auth()->id(),
                    'original_name' => $file->getClientOriginalName(),
                    'description' => $cleanDescription,
                    'disk' => 'local',
                    'path' => $path,
                    'mime_type' => $file->getMimeType() ?: 'application/octet-stream',
                    'size_bytes' => $file->getSize(),
                ]);

                AuditEvent::create([
                    'user_id' => auth()->id(),
                    'event' => 'evidence.uploaded',
                    'subject_type' => SupportingEvidence::class,
                    'subject_id' => $evidence->id,
                    'after' => array_filter([
                        'progress_report_id' => $report->id,
                        'original_name' => $evidence->original_name,
                        'description' => $cleanDescription,
                    ], fn ($v) => $v !== null),
                ]);
            });
        } catch (\Throwable $e) {
            Storage::disk('local')->delete($path);
            throw $e;
        }
    }

    public function download(Request $request, SupportingEvidence $evidence): StreamedResponse
    {
        Gate::authorize('view', $evidence->report->output);
        /** @var FilesystemAdapter $disk */
        $disk = Storage::disk($evidence->disk);

        if ($request->boolean('preview') && $this->isPreviewableMime($evidence->mime_type)) {
            return $disk->response($evidence->path, $evidence->original_name, [
                'Content-Disposition' => 'inline; filename="'.addslashes($evidence->original_name).'"',
            ]);
        }

        return $disk->download($evidence->path, $evidence->original_name);
    }

    private function isPreviewableMime(?string $mime): bool
    {
        return $mime !== null && (
            $mime === 'application/pdf'
            || str_starts_with($mime, 'image/')
        );
    }

    public function destroy(SupportingEvidence $evidence): RedirectResponse
    {
        abort_unless(
            auth()->user()->isAdmin() || Gate::allows('update', $evidence->report->output),
            403
        );
        abort_unless(
            auth()->user()->isAdmin()
                || (int) $evidence->report->institution_id === (int) auth()->user()->institution_id,
            403
        );
        abort_unless(
            in_array($evidence->report->status, ['draft', 'internal_review', 'changes_requested'], true)
                && $evidence->submission_id === null
                && ($evidence->uploaded_by === auth()->id() || auth()->user()->isAdmin()),
            403
        );

        $before = ['original_name' => $evidence->original_name, 'progress_report_id' => $evidence->progress_report_id];
        $disk = Storage::disk($evidence->disk);
        abort_unless($disk->exists($evidence->path), 500, 'Berkas bukti tidak ditemukan di penyimpanan.');
        abort_unless($disk->delete($evidence->path), 500, 'Berkas bukti gagal dihapus.');
        $evidence->delete();

        AuditEvent::create([
            'user_id' => auth()->id(),
            'event' => 'evidence.deleted',
            'subject_type' => SupportingEvidence::class,
            'subject_id' => $evidence->id,
            'before' => $before,
        ]);

        return back()
            ->with('status', 'Bukti dukung pada draf dihapus.')
            ->with('active_tab', 'tab-bukti');
    }
}
