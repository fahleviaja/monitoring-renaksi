<?php

namespace App\Http\Controllers;

use App\Models\AuditEvent;
use App\Models\ProgressReport;
use App\Models\OutputReportingSchedule;
use App\Models\SupportingEvidence;
use Illuminate\Filesystem\FilesystemAdapter;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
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
            in_array($report->status, ['draft', 'changes_requested'], true),
            403
        );
        $schedule = OutputReportingSchedule::query()
            ->where('output_id', $report->output_id)
            ->where('reporting_period_id', $report->reporting_period_id)
            ->first();
        $deadline = $report->status === 'changes_requested'
            ? $schedule?->revision_deadline_at
            : $schedule?->due_at;
        if (! $deadline || now()->gt($deadline)) {
            throw ValidationException::withMessages([
                'evidence' => 'Batas waktu pelaporan atau revisi telah lewat.',
            ]);
        }

        $data = $request->validate([
            'evidence' => ['required', 'file', 'mimes:pdf,docx,xlsx,zip,jpg,jpeg,png', 'max:25600'],
        ]);

        $file = $data['evidence'];
        $path = $file->store('renaksi-evidence', 'local');
        abort_unless($path, 500, 'Bukti dukung gagal disimpan.');

        try {
            DB::transaction(function () use ($file, $path, $report): void {
                $evidence = $report->evidence()->create([
                    'submission_id' => null,
                    'uploaded_by' => auth()->id(),
                    'original_name' => $file->getClientOriginalName(),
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
                    'after' => ['progress_report_id' => $report->id, 'original_name' => $evidence->original_name],
                ]);
            });
        } catch (\Throwable $e) {
            Storage::disk('local')->delete($path);
            throw $e;
        }

        return back()
            ->with('status', 'Bukti dukung berhasil diunggah.')
            ->with('active_tab', 'tab-bukti');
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
            in_array($evidence->report->status, ['draft', 'changes_requested'], true)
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
