<?php

namespace App\Http\Controllers;

use App\Models\Output;
use App\Models\AuditEvent;
use App\Models\OfficialOutputProgress;
use App\Models\OutputDiscussion;
use App\Models\ProgressReport;
use App\Models\ReportingPeriod;
use App\Models\OutputReportingSchedule;
use App\Services\ReportingPeriodProvisioner;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class OutputController extends Controller
{
    public function show(Output $output): View
    {
        Gate::authorize('view', $output);

        $output->load([
            'activity.program.strategy',
            'activity.program.subStrategy',
            'activity.programTarget',
            'institutions',
            'discussions.user',
        ]);

        $reportQuery = ProgressReport::query()
            ->where('output_id', $output->id)
            ->with(['institution', 'reportingPeriod', 'user', 'reviewer', 'evidence.uploader', 'submissions.user', 'submissions.reviewer', 'submissions.evidence.uploader']);
        $reports = $reportQuery->latest()->get();

        $officialProgress = OfficialOutputProgress::query()
            ->where('output_id', $output->id)
            ->with(['reportingPeriod', 'decider', 'sourceReport.institution'])
            ->get();
        $officialProgressByPeriod = $officialProgress->keyBy('reporting_period_id');

        $discussionIds = $output->discussions->modelKeys();
        $auditEvents = AuditEvent::query()
            ->where(function ($query) use ($reports, $officialProgress, $discussionIds): void {
                $query->where(function ($query) use ($reports): void {
                    $query->where('subject_type', ProgressReport::class)
                        ->whereIn('subject_id', $reports->modelKeys());
                })->orWhere(function ($query) use ($officialProgress): void {
                    $query->where('subject_type', OfficialOutputProgress::class)
                        ->whereIn('subject_id', $officialProgress->modelKeys());
                })->orWhere(function ($query) use ($discussionIds): void {
                    $query->where('subject_type', OutputDiscussion::class)
                        ->whereIn('subject_id', $discussionIds);
                });
            })
            ->with('user')
            ->latest()
            ->get();
        $internalReviewsByReport = $auditEvents
            ->where('event', 'report.internal_reviewed')
            ->groupBy('subject_id');

        $latestOfficial = $officialProgress
            ->sortByDesc(fn ($progress): string => sprintf(
                '%04d-%02d-%010d',
                $progress->reportingPeriod->year,
                $progress->reportingPeriod->month,
                $progress->id
            ))
            ->first();

        $output->setAttribute('current_progress', $latestOfficial?->progress_percentage);
        $output->setAttribute('current_report', $latestOfficial);
        $canSubmitReport = auth()->user()->isOperator() && Gate::allows('update', $output);
        $institutionId = auth()->user()->institution_id;
        if ($canSubmitReport) {
            app(ReportingPeriodProvisioner::class)->ensureAnyMonthlyPeriodExists(auth()->id());
        }
        $schedules = $canSubmitReport
            ? OutputReportingSchedule::query()
                ->where('output_id', $output->id)
                ->get()
                ->keyBy('reporting_period_id')
            : collect();
        $periods = $canSubmitReport
            ? ReportingPeriod::query()
                ->where('status', 'open')
                ->whereNotNull('month')
                ->orderBy('year')
                ->orderBy('month')
                ->get()
                ->filter(function (ReportingPeriod $period) use ($reports, $schedules, $institutionId): bool {
                    $report = $reports->first(fn ($candidate): bool => (int) $candidate->reporting_period_id === (int) $period->id
                        && (int) $candidate->institution_id === (int) $institutionId);
                    $isRevision = $report?->status === 'changes_requested'
                        || ($report?->status === 'internal_review' && $report->submissions->isNotEmpty());

                    if ($report && ! in_array($report->status, ['draft', 'internal_review', 'changes_requested'], true)) {
                        return false;
                    }

                    $schedule = $schedules->get($period->id);
                    if ($schedule) {
                        $deadline = $isRevision
                            ? $schedule->revision_deadline_at
                            : $schedule->due_at;
                        if (! $deadline || now()->gt($deadline)) {
                            return false;
                        }
                        if ($isRevision && $report->revision_count >= $schedule->max_revisions) {
                            return false;
                        }
                    }

                    return true;
                })
                ->values()
            : collect();
        $draft = $canSubmitReport
            ? $reports->first(fn ($report): bool => (int) $report->institution_id === (int) $institutionId
                && in_array($report->status, ['draft', 'internal_review', 'changes_requested'], true)
                && $periods->contains(fn ($period): bool => (int) $period->id === (int) $report->reporting_period_id))
            : null;
        $draft?->load('evidence');
        $changeRequest = $canSubmitReport
            ? $reports->first(fn ($report): bool => (int) $report->institution_id === (int) $institutionId
                && ($report->status === 'changes_requested'
                    || ($report->status === 'internal_review' && filled($report->review_note) && $report->submissions->isNotEmpty())))
            : null;
        $approvedReportsByPeriod = $reports->where('status', 'approved')->groupBy('reporting_period_id');
        $reviewablePeriodIds = [];
        foreach ($reports->groupBy('reporting_period_id') as $periodId => $periodReports) {
            $hasApproved = false;
            $hasPendingReview = false;
            foreach ($periodReports as $periodReport) {
                $hasApproved = $hasApproved || $periodReport->status === 'approved';
                $hasPendingReview = $hasPendingReview || $periodReport->status === 'submitted';
            }
            if ($hasApproved && ! $hasPendingReview) {
                $reviewablePeriodIds[] = $periodId;
            }
        }
        $officialReviewPeriods = auth()->user()->isAdmin()
            ? ReportingPeriod::query()->whereIn('id', $reviewablePeriodIds)->orderBy('year')->orderBy('month')->get()
            : collect();
        $pendingOtherPjByPeriod = collect();
        if (auth()->user()->isAdmin() && $officialReviewPeriods->isNotEmpty()) {
            $responsibleInstitutions = $output->institutions->where('pivot.role', 'responsible')->values();
            foreach ($officialReviewPeriods as $period) {
                $approvedInstitutionIds = $reports
                    ->where('reporting_period_id', $period->id)
                    ->where('status', 'approved')
                    ->pluck('institution_id')
                    ->map(fn ($id): int => (int) $id)
                    ->all();
                $missingInstitutions = $responsibleInstitutions
                    ->filter(fn ($institution): bool => ! in_array((int) $institution->id, $approvedInstitutionIds, true))
                    ->values();
                if ($missingInstitutions->isNotEmpty()) {
                    $pendingOtherPjByPeriod->put($period->id, $missingInstitutions);
                }
            }
        }

        return view('outputs.show', [
            'output' => $output,
            'reports' => $reports,
            'auditEvents' => $auditEvents,
            'internalReviewsByReport' => $internalReviewsByReport,
            'periods' => $periods,
            'schedules' => $schedules,
            'draft' => $draft,
            'changeRequest' => $changeRequest,
            'officialProgressByPeriod' => $officialProgressByPeriod,
            'approvedReportsByPeriod' => $approvedReportsByPeriod,
            'officialReviewPeriods' => $officialReviewPeriods,
            'pendingOtherPjByPeriod' => $pendingOtherPjByPeriod,
            'canSubmitReport' => $canSubmitReport,
        ]);
    }
}
