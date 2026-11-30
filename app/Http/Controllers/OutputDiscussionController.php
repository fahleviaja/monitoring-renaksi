<?php

namespace App\Http\Controllers;

use App\Models\AuditEvent;
use App\Models\Output;
use App\Models\OutputDiscussion;
use Illuminate\Filesystem\FilesystemAdapter;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\StreamedResponse;

class OutputDiscussionController extends Controller
{
    public function store(Request $request, Output $output): RedirectResponse
    {
        Gate::authorize('participateInDiscussion', $output);

        $data = $request->validate([
            'message' => ['nullable', 'string', 'max:10000'],
            'document' => ['nullable', 'file', 'mimes:pdf,docx,xlsx,zip,jpg,jpeg,png', 'max:25600'],
        ]);
        if (blank($data['message'] ?? null) && ! $request->hasFile('document')) {
            throw ValidationException::withMessages([
                'message' => 'Isi komentar atau lampirkan dokumen sebelum mengirim.',
            ]);
        }

        $file = $request->file('document');
        $path = $file?->store('output-discussions', 'local');
        if ($file && ! $path) {
            abort(500, 'Dokumen diskusi gagal disimpan.');
        }

        $userId = (int) $request->user()->getKey();
        $outputId = (int) $output->getKey();

        try {
            DB::transaction(function () use ($data, $file, $output, $outputId, $path, $userId): void {
                $discussion = $output->discussions()->create([
                    'user_id' => $userId,
                    'message' => $data['message'] ?? null,
                    'original_name' => $file?->getClientOriginalName(),
                    'disk' => $file ? 'local' : null,
                    'path' => $path,
                    'mime_type' => $file?->getMimeType(),
                    'size_bytes' => $file?->getSize(),
                ]);

                AuditEvent::create([
                    'user_id' => $userId,
                    'event' => 'output.discussion_posted',
                    'subject_type' => OutputDiscussion::class,
                    'subject_id' => $discussion->id,
                    'after' => [
                        'output_id' => $outputId,
                        'has_document' => $file !== null,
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
            ->with('status', 'Komentar atau dokumen diskusi berhasil dikirim.')
            ->with('active_tab', 'tab-diskusi');
    }

    public function download(Request $request, OutputDiscussion $discussion): StreamedResponse
    {
        Gate::authorize('view', $discussion->output);
        abort_unless($discussion->path && $discussion->disk, 404);
        /** @var FilesystemAdapter $disk */
        $disk = Storage::disk($discussion->disk);
        abort_unless($disk->exists($discussion->path), 500, 'Berkas diskusi tidak ditemukan di penyimpanan.');

        if ($request->boolean('preview') && ($discussion->mime_type === 'application/pdf' || str_starts_with((string) $discussion->mime_type, 'image/'))) {
            return $disk->response($discussion->path, $discussion->original_name, [
                'Content-Disposition' => 'inline; filename="'.addslashes((string) $discussion->original_name).'"',
            ]);
        }

        return $disk->download($discussion->path, $discussion->original_name);
    }

    public function destroy(Request $request, OutputDiscussion $discussion): RedirectResponse
    {
        Gate::authorize('participateInDiscussion', $discussion->output);
        abort_unless(
            $request->user()->isAdmin() || (int) $discussion->user_id === (int) $request->user()->getKey(),
            403,
            'Anda tidak berwenang menghapus komentar diskusi ini.'
        );

        $before = [
            'output_id' => $discussion->output_id,
            'user_id' => $discussion->user_id,
            'original_name' => $discussion->original_name,
        ];

        if ($discussion->path && $discussion->disk) {
            $disk = Storage::disk($discussion->disk);
            if ($disk->exists($discussion->path)) {
                $disk->delete($discussion->path);
            }
        }

        $discussionId = $discussion->id;
        $discussion->delete();

        AuditEvent::create([
            'user_id' => $request->user()->getKey(),
            'event' => 'output.discussion_deleted',
            'subject_type' => OutputDiscussion::class,
            'subject_id' => $discussionId,
            'before' => $before,
        ]);

        return back()
            ->with('status', 'Komentar diskusi berhasil dihapus.')
            ->with('active_tab', 'tab-diskusi');
    }
}
