<?php

namespace App\Http\Controllers;

use App\Services\MonitoringData;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class MonitoringController extends Controller
{
    public function index(Request $request, MonitoringData $monitoringData): View
    {
        $allOutputs = $monitoringData->outputsFor(auth()->user());
        $strategyOptions = $allOutputs->map(fn ($output) => $output->activity->program->strategy)->unique('id')->values();
        $responsibleInstitutionOptions = $allOutputs
            ->flatMap(fn ($output) => $output->institutions->where('pivot.role', 'responsible'))
            ->unique('id')
            ->sortBy('name')
            ->values();
        $relatedInstitutionOptions = $allOutputs
            ->flatMap(fn ($output) => $output->institutions->where('pivot.role', 'related'))
            ->unique('id')
            ->sortBy('name')
            ->values();
        $outputs = $this->filterOutputs($allOutputs, $request);
        $tree = [];

        foreach ($outputs as $output) {
            $activity = $output->activity;
            $program = $activity->program;
            $strategy = $program->strategy;
            $target = $activity->programTarget;

            $tree[$strategy->id]['strategy'] = $strategy;
            $tree[$strategy->id]['programs'][$program->id]['program'] = $program;
            $tree[$strategy->id]['programs'][$program->id]['targets'][$target?->id ?? 0]['target'] = $target;
            $tree[$strategy->id]['programs'][$program->id]['targets'][$target?->id ?? 0]['activities'][$activity->id]['activity'] = $activity;
            $tree[$strategy->id]['programs'][$program->id]['targets'][$target?->id ?? 0]['activities'][$activity->id]['outputs'][] = $output;
        }

        return view('monev', [
            'tree' => $tree,
            'resultsCount' => $outputs->count(),
            'strategyOptions' => $strategyOptions,
            'responsibleInstitutionOptions' => $responsibleInstitutionOptions,
            'relatedInstitutionOptions' => $relatedInstitutionOptions,
        ]);
    }

    public function export(Request $request, MonitoringData $monitoringData): StreamedResponse
    {
        $outputs = $this->filterOutputs($monitoringData->outputsFor(auth()->user()), $request);
        $filename = 'monitoring-renaksi-'.now()->format('Ymd-His').'.csv';

        return response()->streamDownload(function () use ($outputs): void {
            $handle = fopen('php://output', 'w');
            fwrite($handle, "\xEF\xBB\xBF");
            fputcsv($handle, [
                'Strategi',
                'Sub Strategi',
                'Program',
                'Sasaran Program',
                'Kode Kegiatan',
                'Kegiatan',
                'Keluaran',
                'Instansi Penanggung Jawab',
                'Instansi Terkait',
                'Target Waktu Penyelesaian',
                'Progres Resmi (%)',
                'Status Pelaksanaan',
                'Periode Progres Terakhir',
            ]);

            foreach ($outputs as $output) {
                $activity = $output->activity;
                $program = $activity->program;
                $current = $output->current_report;
                fputcsv($handle, [
                    'Strategi '.$program->strategy->official_number.' - '.$program->strategy->name,
                    $program->subStrategy?->name ?? '',
                    $program->name,
                    $activity->programTarget?->name ?? '',
                    $activity->official_code,
                    $activity->name,
                    $output->name,
                    $output->institutions->where('pivot.role', 'responsible')->pluck('name')->join('; '),
                    $output->institutions->where('pivot.role', 'related')->pluck('name')->join('; '),
                    $output->target_completion ?? '',
                    $output->current_progress ?? '',
                    $current?->execution_status ?? 'Belum ada laporan disetujui',
                    $current?->reportingPeriod ? ($current->reportingPeriod->name.' '.$current->reportingPeriod->year) : '',
                ]);
            }

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    private function filterOutputs(Collection $outputs, Request $request): Collection
    {
        $search = mb_strtolower(mb_substr(trim((string) $request->input('q', '')), 0, 100));
        $status = $request->input('status');
        $strategyId = $request->input('strategy');
        $responsibleInstitutionId = $request->input('responsible_institution');
        $relatedInstitutionId = $request->input('related_institution');

        if (
            $search === ''
            && ! in_array($status, ['completed', 'in-progress', 'zero', 'unreported'], true)
            && ! $strategyId
            && ($responsibleInstitutionId === null || $responsibleInstitutionId === '')
            && ($relatedInstitutionId === null || $relatedInstitutionId === '')
        ) {
            return $outputs;
        }

        return $outputs->filter(function ($output) use ($search, $status, $strategyId, $responsibleInstitutionId, $relatedInstitutionId): bool {
            $progress = $output->current_progress;
            $text = implode(' ', [
                $output->name,
                $output->activity->official_code,
                $output->activity->name,
                $output->activity->program->name,
                $output->activity->program->strategy->name,
                $output->activity->programTarget?->name ?? '',
                $output->institutions->pluck('name')->implode(' '),
            ]);
            $matchesSearch = $search === '' || str_contains(mb_strtolower($text), $search);
            $matchesStatus = match ($status) {
                'completed' => $progress === 100,
                'in-progress' => $progress !== null && $progress > 0 && $progress < 100,
                'zero' => $progress === 0,
                'unreported' => $progress === null,
                default => true,
            };
            $matchesStrategy = ! $strategyId || (string) $output->activity->program->strategy_id === (string) $strategyId;
            $matchesResponsibleInstitution = $responsibleInstitutionId === null
                || $responsibleInstitutionId === ''
                || $output->institutions
                    ->where('pivot.role', 'responsible')
                    ->contains('id', (int) $responsibleInstitutionId);
            $matchesRelatedInstitution = $relatedInstitutionId === null
                || $relatedInstitutionId === ''
                || $output->institutions
                    ->where('pivot.role', 'related')
                    ->contains('id', (int) $relatedInstitutionId);

            return $matchesSearch
                && $matchesStatus
                && $matchesStrategy
                && $matchesResponsibleInstitution
                && $matchesRelatedInstitution;
        });
    }
}
