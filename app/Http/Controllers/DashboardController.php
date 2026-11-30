<?php

namespace App\Http\Controllers;

use App\Models\AuditEvent;
use App\Services\MonitoringData;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(MonitoringData $monitoringData): View
    {
        $outputs = $monitoringData->outputsFor(auth()->user());
        $reported = $outputs->filter(fn ($output) => $output->current_progress !== null);
        $strategies = $outputs->groupBy(fn ($output) => $output->activity->program->strategy->id)
            ->map(function ($items) {
                $reports = $items->pluck('current_report')->filter();

                return [
                    'strategy' => $items->first()->activity->program->strategy,
                    'total' => $items->count(),
                    'reported' => $reports->count(),
                    'completed' => $reports->where('execution_status', 'Terlaksana')->count(),
                    'in_progress' => $reports->where('execution_status', 'Dalam Proses')->count(),
                ];
            })->values();
        $programCount = $outputs->pluck('activity.program_id')->unique()->count();
        $responsibleByInstitution = [];
        foreach ($outputs as $output) {
            foreach ($output->institutions as $institution) {
                if ($institution->pivot->role !== 'responsible') {
                    continue;
                }

                $responsibleByInstitution[$institution->id]['institution'] = $institution;
                $responsibleByInstitution[$institution->id]['reported'][] = $output->current_report !== null;
            }
        }
        $institutionProgress = collect($responsibleByInstitution)->map(function ($item) {
            return [
                'institution' => $item['institution'],
                'reported' => collect($item['reported'])->filter()->count(),
                'total' => count($item['reported']),
            ];
        })->values();

        $activityQuery = AuditEvent::query()
            ->whereIn('event', ['report.submitted', 'report.approved', 'report.changes_requested', 'report.official_progress_decided', 'output.discussion_posted'])
            ->latest()
            ->with('user')
            ->limit(5);
        if (! auth()->user()->isAdmin()) {
            $activityQuery->where('user_id', auth()->id());
        }
        $activities = $activityQuery->get();
        $completedCount = $reported->filter(fn ($output) => $output->current_report->execution_status === 'Terlaksana')->count();
        $inProgressCount = $reported->filter(fn ($output) => $output->current_report->execution_status === 'Dalam Proses')->count();
        $notExecutedCount = $reported->filter(fn ($output) => in_array($output->current_report->execution_status, ['Belum Terlaksana', 'Tidak Terlaksana'], true))->count();

        return view('dashboard', [
            'outputs' => $outputs,
            'strategies' => $strategies,
            'programCount' => $programCount,
            'institutionProgress' => $institutionProgress,
            'reportedCount' => $reported->count(),
            'completedCount' => $completedCount,
            'inProgressCount' => $inProgressCount,
            'notExecutedCount' => $notExecutedCount,
            'unreportedCount' => $outputs->count() - $reported->count(),
            'donutCompleted' => $completedCount,
            'donutInProgress' => $inProgressCount,
            'donutWaiting' => $outputs->count() - $completedCount - $inProgressCount - $notExecutedCount,
            'activities' => $activities,
        ]);
    }
}
