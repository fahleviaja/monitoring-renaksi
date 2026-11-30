<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditEvent;
use App\Models\Institution;
use App\Models\OfficialOutputProgress;
use App\Models\Output;
use App\Models\OutputReportingSchedule;
use App\Models\ReportingPeriod;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ReportingPeriodController extends Controller
{
    public function index(Request $request): View
    {
        $periods = ReportingPeriod::query()
            ->withCount('reports')
            ->orderByDesc('year')
            ->orderByDesc('month')
            ->get();
        $selectedPeriod = ReportingPeriod::query()->find($request->integer('period'))
            ?? $periods->first();

        $search = trim((string) $request->input('q', ''));
        $institutionId = $request->integer('institution');

        $outputs = $selectedPeriod
            ? Output::query()
                ->whereHas('institutions', fn ($query) => $query->where('output_institutions.role', 'responsible'))
                ->when($search !== '', function ($query) use ($search): void {
                    $query->where(function ($subQuery) use ($search): void {
                        $subQuery->where('name', 'like', '%'.$search.'%')
                            ->orWhereHas('activity', fn ($actQuery) => $actQuery
                                ->where('official_code', 'like', '%'.$search.'%')
                                ->orWhere('name', 'like', '%'.$search.'%'));
                    });
                })
                ->when($institutionId > 0, function ($query) use ($institutionId): void {
                    $query->whereHas('institutions', fn ($instQuery) => $instQuery
                        ->where('institutions.id', $institutionId)
                        ->where('output_institutions.role', 'responsible'));
                })
                ->with(['activity', 'institutions' => fn ($query) => $query->wherePivot('role', 'responsible')])
                ->orderBy('source_page')
                ->orderBy('id')
                ->get()
            : collect();
        $schedules = $selectedPeriod
            ? OutputReportingSchedule::query()
                ->where('reporting_period_id', $selectedPeriod->id)
                ->get()
                ->keyBy('output_id')
            : collect();
        $responsibleInstitutions = Institution::query()
            ->whereHas('outputs', fn ($query) => $query->where('output_institutions.role', 'responsible'))
            ->orderBy('name')
            ->get(['id', 'name']);

        return view('admin.periods', [
            'periods' => $periods,
            'selectedPeriod' => $selectedPeriod,
            'outputs' => $outputs,
            'schedules' => $schedules,
            'responsibleInstitutions' => $responsibleInstitutions,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => [
                'required',
                'string',
                'max:100',
                Rule::unique('reporting_periods', 'name')->where('year', $request->input('year')),
            ],
            'year' => ['required', 'integer', 'between:2000,2100'],
            'month' => [
                'required',
                'integer',
                'between:1,12',
                Rule::unique('reporting_periods', 'month')->where('year', $request->input('year')),
            ],
            'starts_at' => ['nullable', 'date'],
            'ends_at' => ['nullable', 'date', 'after_or_equal:starts_at'],
            'status' => ['required', 'in:open,closed'],
        ]);

        $period = ReportingPeriod::create($data + ['created_by' => auth()->id()]);
        AuditEvent::create([
            'user_id' => auth()->id(),
            'event' => 'period.created',
            'subject_type' => ReportingPeriod::class,
            'subject_id' => $period->id,
            'after' => $period->only(['name', 'year', 'month', 'starts_at', 'ends_at', 'status']),
        ]);

        return back()->with('status', 'Periode pelaporan dibuat.');
    }

    public function schedule(Request $request, ReportingPeriod $period, Output $output): RedirectResponse
    {
        abort_unless($output->institutions()->wherePivot('role', 'responsible')->exists(), 422,
            'Keluaran ini tidak memiliki Penanggung Jawab.');

        $data = $request->validate([
            'due_at' => ['required', 'date'],
            'max_revisions' => ['required', 'integer', 'between:0,20'],
            'revision_deadline_at' => [
                'nullable',
                'required_unless:max_revisions,0',
                'date',
                'after_or_equal:due_at',
            ],
        ]);
        if ((int) $data['max_revisions'] === 0) {
            $data['revision_deadline_at'] = null;
        }

        $schedule = OutputReportingSchedule::updateOrCreate(
            ['output_id' => $output->id, 'reporting_period_id' => $period->id],
            $data,
        );
        AuditEvent::create([
            'user_id' => auth()->id(),
            'event' => 'period.output_schedule_changed',
            'subject_type' => OutputReportingSchedule::class,
            'subject_id' => $schedule->id,
            'after' => $schedule->only(['output_id', 'reporting_period_id', 'due_at', 'max_revisions', 'revision_deadline_at']),
        ]);

        return redirect()->route('admin.periods', ['period' => $period->id])
            ->with('status', 'Deadline dan batas revisi Keluaran diperbarui.');
    }

    public function toggle(ReportingPeriod $period): RedirectResponse
    {
        $before = ['status' => $period->status];
        DB::transaction(function () use ($period, $before): void {
            $period->update(['status' => $period->status === 'open' ? 'closed' : 'open']);
            AuditEvent::create([
                'user_id' => auth()->id(),
                'event' => 'period.status_changed',
                'subject_type' => ReportingPeriod::class,
                'subject_id' => $period->id,
                'before' => $before,
                'after' => ['status' => $period->status],
            ]);
        });

        return back()->with('status', 'Status periode diperbarui.');
    }

    public function bulkSchedule(Request $request, ReportingPeriod $period): RedirectResponse
    {
        $data = $request->validate([
            'due_at' => ['required', 'date'],
            'max_revisions' => ['required', 'integer', 'between:0,20'],
            'revision_deadline_at' => [
                'nullable',
                'required_unless:max_revisions,0',
                'date',
                'after_or_equal:due_at',
            ],
            'scope' => ['required', 'in:missing_only,all'],
        ]);
        if ((int) $data['max_revisions'] === 0) {
            $data['revision_deadline_at'] = null;
        }

        $outputIds = Output::query()
            ->whereHas('institutions', fn ($query) => $query->where('output_institutions.role', 'responsible'))
            ->pluck('id');

        if ($data['scope'] === 'missing_only') {
            $existingIds = OutputReportingSchedule::query()
                ->where('reporting_period_id', $period->id)
                ->pluck('output_id');
            $outputIds = $outputIds->diff($existingIds)->values();
        }

        $updatedCount = 0;
        DB::transaction(function () use ($data, $outputIds, $period, &$updatedCount): void {
            foreach ($outputIds as $outputId) {
                OutputReportingSchedule::updateOrCreate(
                    ['output_id' => $outputId, 'reporting_period_id' => $period->id],
                    [
                        'due_at' => $data['due_at'],
                        'max_revisions' => $data['max_revisions'],
                        'revision_deadline_at' => $data['revision_deadline_at'],
                    ]
                );
                $updatedCount++;
            }

            AuditEvent::create([
                'user_id' => auth()->id(),
                'event' => 'period.bulk_schedule_changed',
                'subject_type' => ReportingPeriod::class,
                'subject_id' => $period->id,
                'after' => [
                    'scope' => $data['scope'],
                    'updated_outputs' => $updatedCount,
                    'due_at' => $data['due_at'],
                    'max_revisions' => (int) $data['max_revisions'],
                    'revision_deadline_at' => $data['revision_deadline_at'],
                ],
            ]);
        });

        return redirect()->route('admin.periods', ['period' => $period->id])
            ->with('status', "Deadline dan batas revisi diperbarui untuk {$updatedCount} Keluaran.");
    }

    public function destroy(ReportingPeriod $period): RedirectResponse
    {
        $hasReports = $period->reports()->exists();
        $hasOfficialProgress = OfficialOutputProgress::query()->where('reporting_period_id', $period->id)->exists();
        abort_if(
            $hasReports || $hasOfficialProgress,
            409,
            'Periode yang sudah memiliki laporan atau progres resmi tidak dapat dihapus.'
        );

        $before = $period->only(['name', 'year', 'month', 'status']);
        $periodId = $period->id;

        DB::transaction(function () use ($period, $periodId, $before): void {
            OutputReportingSchedule::query()->where('reporting_period_id', $periodId)->delete();
            $period->delete();

            AuditEvent::create([
                'user_id' => auth()->id(),
                'event' => 'period.deleted',
                'subject_type' => ReportingPeriod::class,
                'subject_id' => $periodId,
                'before' => $before,
            ]);
        });

        return redirect()->route('admin.periods')->with('status', 'Periode pelaporan kosong berhasil dihapus.');
    }
}
