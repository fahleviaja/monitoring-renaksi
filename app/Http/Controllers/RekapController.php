<?php

namespace App\Http\Controllers;

use App\Models\OfficialOutputProgress;
use App\Models\ReportingPeriod;
use App\Services\MonitoringData;
use App\Services\XlsxExporter;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class RekapController extends Controller
{
    public function __invoke(Request $request, MonitoringData $monitoringData): View
    {
        return view('rekap', $this->buildRecapData($request, $monitoringData));
    }

    public function export(Request $request, MonitoringData $monitoringData, XlsxExporter $xlsxExporter): StreamedResponse
    {
        $data = $this->buildRecapData($request, $monitoringData);
        $outputs = $data['outputs'];
        $periods = $data['periods'];
        $filename = 'rekap-renaksi-'.$data['year'].'-'.now()->format('Ymd-His').'.xlsx';

        $headers = ['Kode Kegiatan', 'Keluaran', 'Instansi Penanggung Jawab'];
        foreach ($periods as $period) {
            $headers[] = $period->name.' '.$period->year;
        }

        $rows = [];
        foreach ($outputs as $output) {
            $row = [
                $output->activity->official_code,
                $output->name,
                $output->institutions->where('pivot.role', 'responsible')->pluck('name')->join('; '),
            ];
            foreach ($periods as $period) {
                if (! $period->id) {
                    $row[] = 'Periode belum dibuat';
                    continue;
                }
                $report = $output->period_reports->get($period->id);
                $row[] = $report
                    ? ($report->progress_percentage.'% ('.$report->execution_status.')')
                    : 'Progres resmi belum ditetapkan';
            }
            $rows[] = $row;
        }

        return $xlsxExporter->download($filename, 'Rekapitulasi '.$data['year'], $headers, $rows);
    }

    private function buildRecapData(Request $request, MonitoringData $monitoringData): array
    {
        $allOutputs = $monitoringData->outputsFor(auth()->user());
        $strategyOptions = $allOutputs->map(fn ($output) => $output->activity->program->strategy)->unique('id')->values();
        $institutionOptions = $allOutputs
            ->flatMap(fn ($output) => $output->institutions->where('pivot.role', 'responsible'))
            ->unique('id')
            ->sortBy('name')
            ->values();

        $search = mb_strtolower(mb_substr(trim((string) $request->input('q', '')), 0, 100));
        $strategyId = $request->input('strategy');
        $institutionId = $request->input('institution');

        $outputs = $allOutputs;
        if ($search !== '' || $strategyId || ($institutionId !== null && $institutionId !== '')) {
            $outputs = $allOutputs->filter(function ($output) use ($search, $strategyId, $institutionId): bool {
                $matchesSearch = $search === '' || str_contains(
                    mb_strtolower($output->name.' '.$output->activity->official_code.' '.$output->activity->name),
                    $search
                );
                $matchesStrategy = ! $strategyId || (string) $output->activity->program->strategy_id === (string) $strategyId;
                $matchesInstitution = $institutionId === null
                    || $institutionId === ''
                    || $output->institutions->where('pivot.role', 'responsible')->contains('id', (int) $institutionId);

                return $matchesSearch && $matchesStrategy && $matchesInstitution;
            })->values();
        }

        $years = ReportingPeriod::query()
            ->whereNotNull('month')
            ->distinct()
            ->orderByDesc('year')
            ->pluck('year');
        if ($years->isEmpty()) {
            $year = (int) now()->year;
            $years = collect([$year]);
        } else {
            $requestedYear = $request->integer('year');
            $currentYear = (int) now()->year;

            if ($request->filled('year') && $years->contains(fn ($availableYear): bool => (int) $availableYear === $requestedYear)) {
                $year = $requestedYear;
            } elseif (! $request->filled('year') && $years->contains(fn ($availableYear): bool => (int) $availableYear === $currentYear)) {
                $year = $currentYear;
            } else {
                $year = (int) $years->first();
            }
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

        return compact('outputs', 'years', 'year', 'quarter', 'month', 'periods', 'strategyOptions', 'institutionOptions');
    }
}
