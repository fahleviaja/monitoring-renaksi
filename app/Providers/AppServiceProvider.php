<?php

namespace App\Providers;

use App\Models\Output;
use App\Models\OutputReportingSchedule;
use App\Models\ProgressReport;
use App\Models\ReportingPeriod;
use App\Policies\OutputPolicy;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Gate::policy(Output::class, OutputPolicy::class);

        View::composer('layouts.app', function ($view): void {
            $user = auth()->user();
            if (! $user) {
                $view->with('topbarNotifications', []);

                return;
            }

            $notifications = [];

            if ($user->isAdmin()) {
                $pendingReports = ProgressReport::query()
                    ->where('status', 'submitted')
                    ->with(['output', 'institution', 'reportingPeriod'])
                    ->latest('submitted_at')
                    ->limit(5)
                    ->get();

                foreach ($pendingReports as $report) {
                    $notifications[] = [
                        'title' => 'Laporan menunggu tinjauan',
                        'detail' => ($report->institution?->name ?? 'PJ').' · '.$report->output->name.' ('.$report->reportingPeriod->name.' '.$report->reportingPeriod->year.')',
                        'url' => route('outputs.show', $report->output_id).'#tab-riwayat',
                    ];
                }
            } elseif ($user->isOperator() && $user->institution_id) {
                $revisionReports = ProgressReport::query()
                    ->where('institution_id', $user->institution_id)
                    ->where('status', 'changes_requested')
                    ->with(['output', 'reportingPeriod'])
                    ->latest('reviewed_at')
                    ->limit(5)
                    ->get();

                foreach ($revisionReports as $report) {
                    $notifications[] = [
                        'title' => 'Laporan perlu revisi',
                        'detail' => $report->output->name.' ('.$report->reportingPeriod->name.' '.$report->reportingPeriod->year.')',
                        'url' => route('outputs.show', $report->output_id).'#tab-update',
                    ];
                }

                $openPeriodIds = ReportingPeriod::query()->where('status', 'open')->pluck('id');
                if ($openPeriodIds->isNotEmpty()) {
                    $upcomingSchedules = OutputReportingSchedule::query()
                        ->whereIn('reporting_period_id', $openPeriodIds)
                        ->where('due_at', '>=', now())
                        ->whereHas('output.institutions', fn ($q) => $q
                            ->where('institutions.id', $user->institution_id)
                            ->where('output_institutions.role', 'responsible'))
                        ->with(['output', 'reportingPeriod'])
                        ->orderBy('due_at')
                        ->limit(5)
                        ->get();

                    foreach ($upcomingSchedules as $schedule) {
                        $alreadyHandled = ProgressReport::query()
                            ->where('output_id', $schedule->output_id)
                            ->where('reporting_period_id', $schedule->reporting_period_id)
                            ->where('institution_id', $user->institution_id)
                            ->whereIn('status', ['submitted', 'approved'])
                            ->exists();
                        if (! $alreadyHandled) {
                            $notifications[] = [
                                'title' => 'Deadline pelaporan: '.$schedule->due_at->format('d M Y H:i'),
                                'detail' => $schedule->output->name.' ('.$schedule->reportingPeriod->name.')',
                                'url' => route('outputs.show', $schedule->output_id).'#tab-update',
                            ];
                        }
                    }
                }
            } elseif ($user->isViewer()) {
                $openPeriods = ReportingPeriod::query()->where('status', 'open')->orderByDesc('year')->orderByDesc('month')->get();
                foreach ($openPeriods as $period) {
                    $notifications[] = [
                        'title' => 'Periode pelaporan dibuka',
                        'detail' => $period->name.' '.$period->year,
                        'url' => route('informasi'),
                    ];
                }
            }

            $view->with('topbarNotifications', $notifications);
        });
    }
}
