<?php

namespace App\Http\Controllers;

use App\Models\OfficialOutputProgress;
use App\Models\ReportingPeriod;
use App\Services\MonitoringData;
use Illuminate\Http\Request;
use Illuminate\View\View;

class RekapController extends Controller
{
    public function __invoke(Request $request, MonitoringData $monitoringData): View
    {
        $outputs = $monitoringData->outputsFor(auth()->user());
        $years = ReportingPeriod::query()
            ->whereNotNull('month')
            ->distinct()
            ->orderByDesc('year')
            ->pluck('year');
        $requestedYear = $request->integer('year');
        if ($years->isEmpty()) {
            $year = (int) now()->year;
            $years = collect([$year]);
        } else {
            $year = $years->contains(fn ($availableYear): bool => (int) $availableYear === $requestedYear)
                ? $requestedYear
                : (int) $years->first();
        }
        $quarter = $request->integer('quarter');
        $month = $request->integer('month');

        $periodQuery = ReportingPeriod::query()
            ->where('year', $year)
            ->whereNotNull('month')
            ->orderBy('month');
        if ($quarter >= 1 && $quarter <= 4) {
            $periodQuery->whereBetween('month', [($quarter - 1) * 3 + 1, $quarter * 3]);
            $month = 0;
        } elseif ($month >= 1 && $month <= 12) {
            $periodQuery->where('month', $month);
        }
        $periodRows = $periodQuery->get();
        $monthNames = [
            1 => 'Januari',
            2 => 'Februari',
            3 => 'Maret',
            4 => 'April',
            5 => 'Mei',
            6 => 'Juni',
            7 => 'Juli',
            8 => 'Agustus',
            9 => 'September',
            10 => 'Oktober',
            11 => 'November',
            12 => 'Desember',
        ];
        $periodsByMonth = $periodRows->keyBy('month');
        $monthsToDisplay = $quarter >= 1 && $quarter <= 4
            ? range(($quarter - 1) * 3 + 1, $quarter * 3)
            : ($month >= 1 && $month <= 12 ? [$month] : $periodRows->pluck('month')->all());
        $periods = collect($monthsToDisplay)->map(function (int $monthNumber) use ($periodsByMonth, $monthNames, $year): object {
            $period = $periodsByMonth->get($monthNumber);

            return (object) [
                'id' => $period?->id,
                'name' => $period?->name ?? $monthNames[$monthNumber],
                'year' => $year,
            ];
        });
        $reports = OfficialOutputProgress::query()
            ->whereIn('output_id', $outputs->pluck('id')->all())
            ->whereIn('reporting_period_id', $periodRows->pluck('id')->all())
            ->with(['reportingPeriod', 'decider'])
            ->get()
            ->groupBy('output_id');
        $outputs->each(function ($output) use ($reports): void {
            $output->setAttribute(
                'period_reports',
                $reports->get($output->id, collect())->keyBy('reporting_period_id')
            );
        });

        return view('rekap', compact('outputs', 'years', 'year', 'quarter', 'month', 'periods'));
    }
}
