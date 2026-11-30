<?php

namespace App\Http\Controllers;

use App\Services\MonitoringData;
use Illuminate\View\View;

class MonitoringController extends Controller
{
    public function index(MonitoringData $monitoringData): View
    {
        $outputs = $monitoringData->outputsFor(auth()->user());
        $strategyOptions = $outputs->map(fn ($output) => $output->activity->program->strategy)->unique('id')->values();
        $responsibleInstitutionOptions = $outputs
            ->flatMap(fn ($output) => $output->institutions->where('pivot.role', 'responsible'))
            ->unique('id')
            ->sortBy('name')
            ->values();
        $relatedInstitutionOptions = $outputs
            ->flatMap(fn ($output) => $output->institutions->where('pivot.role', 'related'))
            ->unique('id')
            ->sortBy('name')
            ->values();
        $search = mb_strtolower(mb_substr(trim((string) request('q', '')), 0, 100));
        $status = request('status');
        $strategyId = request('strategy');
        $responsibleInstitutionId = request('responsible_institution');
        $relatedInstitutionId = request('related_institution');
        if (
            $search !== ''
            || in_array($status, ['completed', 'in-progress', 'zero', 'unreported'], true)
            || $strategyId
            || ($responsibleInstitutionId !== null && $responsibleInstitutionId !== '')
            || ($relatedInstitutionId !== null && $relatedInstitutionId !== '')
        ) {
            $outputs = $outputs->filter(function ($output) use ($search, $status, $strategyId, $responsibleInstitutionId, $relatedInstitutionId): bool {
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
}
