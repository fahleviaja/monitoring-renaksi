<?php

namespace App\Http\Controllers;

use App\Models\Activity;
use App\Models\Announcement;
use App\Models\AuditEvent;
use App\Models\Institution;
use App\Models\Output;
use App\Models\Program;
use App\Models\ReportingPeriod;
use App\Models\Strategy;
use Illuminate\Filesystem\FilesystemAdapter;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;

class InformationController extends Controller
{
    public function __invoke(): View
    {
        $openPeriods = ReportingPeriod::query()
            ->where('status', 'open')
            ->orderByDesc('year')
            ->orderByDesc('month')
            ->get();

        $allPeriods = ReportingPeriod::query()
            ->orderByDesc('year')
            ->orderByDesc('month')
            ->limit(12)
            ->get();

        $masterSummary = [
            'strategies' => Strategy::query()->count(),
            'programs' => Program::query()->count(),
            'activities' => Activity::query()->count(),
            'outputs' => Output::query()->count(),
            'institutions' => Institution::query()->count(),
        ];

        $announcements = Announcement::query()
            ->with('author')
            ->orderByDesc('published_at')
            ->orderByDesc('id')
            ->get();

        $hasPerpresPdf = is_file(base_path('bahan/perpres-41-2026.pdf'));

        return view('informasi', compact('openPeriods', 'allPeriods', 'masterSummary', 'announcements', 'hasPerpresPdf'));
    }

    public function downloadPerpres(): BinaryFileResponse
    {
        $path = base_path('bahan/perpres-41-2026.pdf');
        abort_unless(is_file($path), 404, 'Dokumen PDF Perpres tidak tersedia di server.');

        return response()->file($path, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="Perpres-41-2026.pdf"',
        ]);
    }

    public function storeAnnouncement(Request $request): RedirectResponse
    {
        abort_unless($request->user()->isAdmin(), 403);

        $data = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'category' => ['required', 'in:Berita,Pemberitahuan,Dokumen'],
            'content' => ['nullable', 'string', 'max:10000'],
            'attachment' => ['nullable', 'file', 'mimes:pdf,docx,xlsx,zip,jpg,jpeg,png', 'max:25600'],
        ]);

        if (blank($data['content'] ?? null) && ! $request->hasFile('attachment')) {
            throw ValidationException::withMessages([
                'content' => 'Isi konten pemberitahuan atau lampirkan berkas sebelum mempublikasikan.',
            ]);
        }

        $file = $request->file('attachment');
        $path = $file?->store('announcements', 'local');
        if ($file && ! $path) {
            abort(500, 'Berkas berita/pemberitahuan gagal disimpan.');
        }

        try {
            DB::transaction(function () use ($data, $file, $path, $request): void {
                $announcement = Announcement::create([
                    'user_id' => $request->user()->getKey(),
                    'title' => trim($data['title']),
                    'category' => $data['category'],
                    'content' => filled($data['content'] ?? null) ? trim((string) $data['content']) : null,
                    'original_name' => $file?->getClientOriginalName(),
                    'disk' => $file ? 'local' : null,
                    'path' => $path,
                    'mime_type' => $file?->getMimeType(),
                    'size_bytes' => $file?->getSize(),
                    'published_at' => now(),
                ]);

                AuditEvent::create([
                    'user_id' => $request->user()->getKey(),
                    'event' => 'announcement.created',
                    'subject_type' => Announcement::class,
                    'subject_id' => $announcement->id,
                    'after' => array_filter([
                        'title' => $announcement->title,
                        'category' => $announcement->category,
                        'original_name' => $announcement->original_name,
                    ], fn ($v) => $v !== null),
                ]);
            });
        } catch (\Throwable $e) {
            if ($path) {
                Storage::disk('local')->delete($path);
            }
            throw $e;
        }

        return redirect(route('informasi').'#berita-pemberitahuan')
            ->with('status', 'Berita atau pemberitahuan berhasil dipublikasikan.');
    }

    public function downloadAnnouncement(Request $request, Announcement $announcement): StreamedResponse
    {
        abort_unless($announcement->path && $announcement->disk, 404);
        /** @var FilesystemAdapter $disk */
        $disk = Storage::disk($announcement->disk);
        abort_unless($disk->exists($announcement->path), 500, 'Berkas pemberitahuan tidak ditemukan di penyimpanan.');

        if ($request->boolean('preview') && ($announcement->mime_type === 'application/pdf' || str_starts_with((string) $announcement->mime_type, 'image/'))) {
            return $disk->response($announcement->path, $announcement->original_name, [
                'Content-Disposition' => 'inline; filename="'.addslashes((string) $announcement->original_name).'"',
            ]);
        }

        return $disk->download($announcement->path, $announcement->original_name);
    }

    public function destroyAnnouncement(Request $request, Announcement $announcement): RedirectResponse
    {
        abort_unless($request->user()->isAdmin(), 403);

        $before = [
            'title' => $announcement->title,
            'category' => $announcement->category,
            'original_name' => $announcement->original_name,
        ];

        if ($announcement->path && $announcement->disk) {
            $disk = Storage::disk($announcement->disk);
            if ($disk->exists($announcement->path)) {
                $disk->delete($announcement->path);
            }
        }

        $announcementId = $announcement->id;
        $announcement->delete();

        AuditEvent::create([
            'user_id' => $request->user()->getKey(),
            'event' => 'announcement.deleted',
            'subject_type' => Announcement::class,
            'subject_id' => $announcementId,
            'before' => $before,
        ]);

        return redirect(route('informasi').'#berita-pemberitahuan')
            ->with('status', 'Berita atau pemberitahuan berhasil dihapus.');
    }
}
