<?php

namespace App\Http\Controllers;

use App\Models\AuditEvent;
use App\Models\OfficialOutputProgress;
use App\Models\Output;
use App\Models\OutputReportingSchedule;
use App\Models\ReportingPeriod;
use App\Services\MonitoringData;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(Request $request, MonitoringData $monitoringData): View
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
            })->sortBy(fn ($item) => $item['strategy']->official_number)->values();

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
        if (! auth()->user()->isAdmin() && ! auth()->user()->isViewer()) {
            $activityQuery->where('user_id', auth()->id());
        }
        $activities = $activityQuery->get();

        $completedCount = $reported->filter(fn ($output) => $output->current_report->execution_status === 'Terlaksana')->count();
        $inProgressCount = $reported->filter(fn ($output) => $output->current_report->execution_status === 'Dalam Proses')->count();
        $notExecutedCount = $reported->filter(fn ($output) => in_array($output->current_report->execution_status, ['Belum Terlaksana', 'Tidak Terlaksana'], true))->count();

        // Yearly trend chart (Target Kumulatif vs Realisasi Kumulatif)
        $availableYears = ReportingPeriod::query()
            ->whereNotNull('month')
            ->distinct()
            ->orderBy('year')
            ->pluck('year');
        if ($availableYears->isEmpty()) {
            $availableYears = collect([(int) now()->year]);
        }
        $currentYear = (int) now()->year;
        $requestedYear = $request->filled('year') ? $request->integer('year') : null;
        if ($requestedYear !== null && $availableYears->contains(fn ($y) => (int) $y === $requestedYear)) {
            $selectedYear = $requestedYear;
        } elseif ($availableYears->contains(fn ($y) => (int) $y === $currentYear)) {
            $selectedYear = $currentYear;
        } else {
            $selectedYear = (int) $availableYears->first();
        }

        $totalOutputs = $outputs->count();
        $periodsInYear = ReportingPeriod::query()
            ->where('year', $selectedYear)
            ->whereNotNull('month')
            ->get()
            ->keyBy('month');
        $officialByPeriod = OfficialOutputProgress::query()
            ->whereIn('output_id', $outputs->pluck('id')->all())
            ->whereIn('reporting_period_id', $periodsInYear->pluck('id')->all())
            ->get()
            ->groupBy('reporting_period_id');

        $shortMonths = [1 => 'Jan', 2 => 'Feb', 3 => 'Mar', 4 => 'Apr', 5 => 'Mei', 6 => 'Jun', 7 => 'Jul', 8 => 'Agt', 9 => 'Sep', 10 => 'Okt', 11 => 'Nov', 12 => 'Des'];
        $monthlyTrend = [];
        $cumulativeCompletedIds = collect();
        foreach (range(1, 12) as $monthNum) {
            $periodRow = $periodsInYear->get($monthNum);
            if ($periodRow) {
                $doneIds = $officialByPeriod->get($periodRow->id, collect())
                    ->filter(fn ($p) => $p->execution_status === 'Terlaksana' || (int) $p->progress_percentage === 100)
                    ->pluck('output_id');
                $cumulativeCompletedIds = $cumulativeCompletedIds->merge($doneIds)->unique();
            }
            // Target ramp across the year (proportional cumulative curve up to total outputs)
            $weight = pow($monthNum / 12, 1.35);
            $monthlyTrend[] = [
                'month' => $shortMonths[$monthNum],
                'target' => $totalOutputs > 0 ? (int) round($totalOutputs * $weight) : 0,
                'realized' => $cumulativeCompletedIds->count(),
            ];
        }

        // Logistics sub-sector status summary
        $sectorDefs = [
            ['name' => 'Transportasi Laut', 'icon' => 'ship', 'keywords' => ['pelabuhan', 'laut', 'kapal', 'maritim', 'short sea', 'peti kemas']],
            ['name' => 'Transportasi Udara', 'icon' => 'plane', 'keywords' => ['bandar udara', 'udara', 'kargo udara', 'penerbangan']],
            ['name' => 'Transportasi Darat', 'icon' => 'truck', 'keywords' => ['jalan', 'tol', 'truk', 'angkutan barang', 'daratan', 'dryport']],
            ['name' => 'Transportasi Rel', 'icon' => 'train', 'keywords' => ['kereta api', 'rel', 'perkeretaapian']],
            ['name' => 'Sistem Logistik Digital', 'icon' => 'cpu', 'keywords' => ['digital', 'platform', 'sistem', 'data', 'integrasi', 'elektronik', 'nle']],
        ];
        $sectorStatuses = collect($sectorDefs)->map(function (array $sector) use ($outputs): array {
            $matched = $outputs->filter(function (Output $output) use ($sector): bool {
                $haystack = mb_strtolower($output->name.' '.$output->activity->name.' '.$output->activity->program->name);
                foreach ($sector['keywords'] as $kw) {
                    if (str_contains($haystack, $kw)) {
                        return true;
                    }
                }

                return false;
            });
            $total = $matched->count();
            $done = $matched->filter(fn ($o) => $o->current_report?->execution_status === 'Terlaksana')->count();
            $inProc = $matched->filter(fn ($o) => $o->current_report?->execution_status === 'Dalam Proses')->count();

            if ($total > 0 && $done === $total) {
                $label = 'Terintegrasi';
                $tone = 'badge-success';
            } elseif ($done > 0) {
                $label = 'Sebagian';
                $tone = 'badge-warning';
            } elseif ($inProc > 0) {
                $label = 'Dalam Proses';
                $tone = 'badge-info';
            } else {
                $label = 'Belum Lapor';
                $tone = 'badge-neutral';
            }

            return [
                'name' => $sector['name'],
                'icon' => $sector['icon'],
                'label' => $label,
                'tone' => $tone,
                'total' => $total,
                'done' => $done,
            ];
        })->all();

        $openPeriod = ReportingPeriod::query()
            ->where('status', 'open')
            ->orderByDesc('year')
            ->orderByDesc('month')
            ->first();
        $nearestDeadline = $openPeriod
            ? OutputReportingSchedule::query()
                ->where('reporting_period_id', $openPeriod->id)
                ->whereNotNull('due_at')
                ->orderBy('due_at')
                ->value('due_at')
            : null;

        $maxTarget = max(1, (int) collect($monthlyTrend)->max('target'), $totalOutputs);
        $yStep = $maxTarget <= 20 ? 5 : 20;
        $yTop = max($yStep, (int) (ceil($maxTarget / $yStep) * $yStep));
        $chartW = 460;
        $chartH = 165;
        $padL = 34;
        $padR = 10;
        $padT = 10;
        $padB = 24;
        $plotW = $chartW - $padL - $padR;
        $plotH = $chartH - $padT - $padB;
        $barSlot = $plotW / 12;
        $barW = 20;
        $chartTicks = [];
        for ($i = 0; $i <= 5; $i++) {
            $chartTicks[] = [
                'val' => (int) round($yTop * ($i / 5)),
                'y' => round($padT + $plotH - ($plotH * ($i / 5)), 1),
            ];
        }
        $chartBars = [];
        $linePts = [];
        foreach ($monthlyTrend as $idx => $pt) {
            $cx = $padL + ($idx + 0.5) * $barSlot;
            $barH = ($pt['target'] / $yTop) * $plotH;
            $ry = round($padT + $plotH - (($pt['realized'] / $yTop) * $plotH), 1);
            $chartBars[] = [
                'month' => $pt['month'],
                'cx' => round($cx, 1),
                'bx' => round($cx - ($barW / 2), 1),
                'by' => round($padT + $plotH - $barH, 1),
                'bh' => round(max(1, $barH), 1),
                'ry' => $ry,
            ];
            $linePts[] = round($cx, 1).','.$ry;
        }

        $donutWaiting = $totalOutputs - $completedCount - $inProgressCount - $notExecutedCount;
        $donutChart = [
            'total' => $totalOutputs,
            'doneRatio' => $totalOutputs ? $completedCount / $totalOutputs * 100 : 0,
            'processRatio' => $totalOutputs ? $inProgressCount / $totalOutputs * 100 : 0,
            'notExecutedRatio' => $totalOutputs ? $notExecutedCount / $totalOutputs * 100 : 0,
            'donePct' => $totalOutputs ? round($completedCount / $totalOutputs * 100) : 0,
            'processPct' => $totalOutputs ? round($inProgressCount / $totalOutputs * 100) : 0,
            'waitingPct' => $totalOutputs ? round($donutWaiting / $totalOutputs * 100) : 0,
            'notExecPct' => $totalOutputs ? round($notExecutedCount / $totalOutputs * 100) : 0,
        ];

        return view('dashboard', [
            'outputs' => $outputs,
            'strategies' => $strategies,
            'programCount' => $programCount,
            'institutionProgress' => $institutionProgress,
            'reportedCount' => $reported->count(),
            'completedCount' => $completedCount,
            'inProgressCount' => $inProgressCount,
            'notExecutedCount' => $notExecutedCount,
            'unreportedCount' => $totalOutputs - $reported->count(),
            'donutCompleted' => $completedCount,
            'donutInProgress' => $inProgressCount,
            'donutWaiting' => $donutWaiting,
            'donutChart' => $donutChart,
            'activities' => $activities,
            'availableYears' => $availableYears,
            'selectedYear' => $selectedYear,
            'trendChart' => [
                'w' => $chartW,
                'h' => $chartH,
                'padL' => $padL,
                'padR' => $padR,
                'barW' => $barW,
                'ticks' => $chartTicks,
                'bars' => $chartBars,
                'linePoints' => implode(' ', $linePts),
            ],
            'sectorStatuses' => $sectorStatuses,
            'openPeriod' => $openPeriod,
            'nearestDeadline' => $nearestDeadline,
        ]);
    }
}
