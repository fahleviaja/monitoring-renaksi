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

        return back()->with('status', 'Komentar atau dokumen diskusi berhasil dikirim.');
    }

    public function download(OutputDiscussion $discussion): StreamedResponse
    {
        Gate::authorize('view', $discussion->output);
        abort_unless($discussion->path && $discussion->disk, 404);
        /** @var FilesystemAdapter $disk */
        $disk = Storage::disk($discussion->disk);
        abort_unless($disk->exists($discussion->path), 500, 'Berkas diskusi tidak ditemukan di penyimpanan.');

        return $disk->download($discussion->path, $discussion->original_name);
    }
}
