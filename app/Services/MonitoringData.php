<?php

namespace App\Services;

use App\Models\Output;
use App\Models\OfficialOutputProgress;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

class MonitoringData
{
    public function outputsFor(User $user): Collection
    {
        if (
            ! $user->isAdmin()
            && ! ($user->isViewer() && $user->is_active)
            && (
                ! $user->isOperator()
                || ! $user->institution_id
                || ! $user->is_active
            )
        ) {
            return collect();
        }

        $query = Output::query()
            ->with([
                'activity.program.strategy',
                'activity.program.subStrategy',
                'activity.programTarget',
                'institutions',
            ])
            ->orderBy('source_page')
            ->orderBy('id');

        if (! $user->isAdmin() && ! $user->isViewer()) {
            $query->whereHas('institutions', function (Builder $institutions) use ($user): void {
                $institutions
                    ->where('institutions.id', $user->institution_id)
                    ->whereIn('output_institutions.role', ['responsible', 'related']);
            });
        }

        /** @var Collection<int, Output> $outputs */
        $outputs = $query->get();
        $reports = OfficialOutputProgress::query()
            ->whereIn('output_id', $outputs->modelKeys())
            ->with('reportingPeriod')
            ->get()
            ->sortByDesc(fn ($progress): string => sprintf(
                '%04d-%02d-%010d',
                $progress->reportingPeriod->year,
                $progress->reportingPeriod->month,
                $progress->id
            ))
            ->unique('output_id')
            ->keyBy('output_id');

        return $outputs->each(function ($output) use ($reports): void {
            $latest = $reports->get($output->id);
            $output->setAttribute('current_report', $latest);
            $output->setAttribute('current_progress', $latest?->progress_percentage);
        });
    }
}
