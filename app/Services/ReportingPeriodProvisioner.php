<?php

namespace App\Services;

use App\Models\ReportingPeriod;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

class ReportingPeriodProvisioner
{
    public const MONTH_NAMES = [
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

    /**
     * Reporting plan years that should be provisioned together.
     *
     * @var list<int>
     */
    public const PLAN_YEARS = [2026, 2027, 2028, 2029];

    /**
     * Ensure all 12 monthly reporting periods exist and are open for the given year.
     *
     * @return Collection<int, ReportingPeriod>
     */
    public function ensureYearOpen(int $year, ?int $createdBy = null): Collection
    {
        $creatorId = $createdBy
            ?? User::query()->where('role', 'admin')->value('id')
            ?? User::query()->orderBy('id')->value('id');

        $periods = collect();

        foreach (self::MONTH_NAMES as $month => $name) {
            $start = Carbon::create($year, $month, 1)->startOfMonth();
            $end = $start->copy()->endOfMonth();

            $period = ReportingPeriod::query()->firstOrCreate(
                ['year' => $year, 'month' => $month],
                [
                    'name' => $name,
                    'starts_at' => $start->toDateString(),
                    'ends_at' => $end->toDateString(),
                    'status' => 'open',
                    'created_by' => $creatorId,
                ]
            );

            $periods->push($period);
        }

        return $periods;
    }

    /**
     * Ensure every reporting plan year has 12 open monthly periods.
     */
    public function ensurePlanYearsOpen(?int $createdBy = null): void
    {
        foreach (self::PLAN_YEARS as $year) {
            $this->ensureYearOpen($year, $createdBy);
        }
    }

    /**
     * Auto-provision open monthly periods for all plan years if none exist yet.
     */
    public function ensureAnyMonthlyPeriodExists(?int $createdBy = null): void
    {
        if (ReportingPeriod::query()->whereNotNull('month')->doesntExist()) {
            $this->ensurePlanYearsOpen($createdBy);
        }
    }
}
