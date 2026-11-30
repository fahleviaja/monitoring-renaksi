<?php

namespace App\Http\Controllers;

use App\Models\AuditEvent;
use App\Models\OfficialOutputProgress;
use App\Models\Output;
use App\Models\ProgressReport;
use App\Models\ReportingPeriod;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class OfficialOutputProgressController extends Controller
{
    public function store(Request $request, Output $output, ReportingPeriod $period): RedirectResponse
    {
        abort_unless(auth()->user()->isAdmin(), 403, 'Hanya Admin Kemenko yang dapat menetapkan progres resmi.');
        abort_unless($period->month !== null, 404);

        $data = $request->validate([
            'progress_percentage' => ['required', 'integer', 'between:0,100'],
            'execution_status' => ['required', 'in:Terlaksana,Belum Terlaksana,Tidak Terlaksana,Dalam Proses'],
            'decision_note' => ['required', 'string', 'max:10000'],
            'source_report_id' => ['nullable', 'integer', 'exists:progress_reports,id'],
        ]);

        DB::transaction(function () use ($data, $output, $period): void {
            $contributions = ProgressReport::query()
                ->where('output_id', $output->id)
                ->where('reporting_period_id', $period->id)
                ->lockForUpdate()
                ->get(['id', 'status']);

            abort_unless(
                $contributions->contains('status', 'approved'),
                409,
                'Setidaknya satu kontribusi PJ harus disetujui sebelum progres resmi ditetapkan.'
            );
            abort_if(
                $contributions->contains('status', 'submitted'),
                409,
                'Tinjau seluruh kontribusi PJ yang masih menunggu pemeriksaan sebelum menetapkan progres resmi.'
            );

            $sourceReportId = $data['source_report_id'] ?? null;
            if ($sourceReportId !== null) {
                $sourceReport = ProgressReport::query()
                    ->whereKey($sourceReportId)
                    ->where('output_id', $output->id)
                    ->where('reporting_period_id', $period->id)
                    ->where('status', 'approved')
                    ->exists();
                abort_unless($sourceReport, 422, 'Sumber progres harus berupa kontribusi disetujui pada Keluaran dan periode ini.');
            }

            $officialProgress = OfficialOutputProgress::query()
                ->where('output_id', $output->id)
                ->where('reporting_period_id', $period->id)
                ->lockForUpdate()
                ->first();
            $before = $officialProgress?->only([
                'progress_percentage',
                'execution_status',
                'decision_note',
                'source_report_id',
                'decided_by',
                'decided_at',
            ]);

            $officialProgress ??= new OfficialOutputProgress([
                'output_id' => $output->id,
                'reporting_period_id' => $period->id,
            ]);
            $officialProgress->fill([
                'progress_percentage' => $data['progress_percentage'],
                'execution_status' => $data['execution_status'],
                'decision_note' => $data['decision_note'],
                'source_report_id' => $sourceReportId,
                'decided_by' => auth()->id(),
                'decided_at' => now(),
            ]);
            $officialProgress->save();

            AuditEvent::create([
                'user_id' => auth()->id(),
                'event' => 'report.official_progress_decided',
                'subject_type' => OfficialOutputProgress::class,
                'subject_id' => $officialProgress->id,
                'before' => $before,
                'after' => $officialProgress->only([
                    'output_id',
                    'reporting_period_id',
                    'progress_percentage',
                    'execution_status',
                    'decision_note',
                    'source_report_id',
                    'decided_by',
                    'decided_at',
                ]),
            ]);
        });

        return back()
            ->with('status', 'Progres resmi Keluaran untuk periode ini berhasil ditetapkan.')
            ->with('active_tab', 'tab-riwayat');
    }
}
