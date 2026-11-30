<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->boolean('must_change_password')->default(false)->after('credentials_ready');
            $table->boolean('initial_credentials_issued')->default(false)->after('must_change_password');
        });

        Schema::table('reporting_periods', function (Blueprint $table): void {
            $table->unsignedTinyInteger('month')->nullable()->after('year');
        });

        Schema::table('progress_reports', function (Blueprint $table): void {
            $table->string('execution_status')->nullable()->after('progress_percentage');
            $table->unsignedSmallInteger('revision_count')->default(0)->after('status');
        });

        Schema::create('output_reporting_schedules', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('output_id')->constrained()->cascadeOnDelete();
            $table->foreignId('reporting_period_id')->constrained()->cascadeOnDelete();
            $table->dateTime('due_at')->nullable();
            $table->unsignedTinyInteger('max_revisions')->default(0);
            $table->dateTime('revision_deadline_at')->nullable();
            $table->timestamps();
            $table->unique(['output_id', 'reporting_period_id']);
        });

        Schema::create('progress_report_submissions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('progress_report_id')->constrained()->cascadeOnDelete();
            $table->unsignedSmallInteger('submission_number');
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->unsignedTinyInteger('progress_percentage');
            $table->string('execution_status');
            $table->text('achievement_summary');
            $table->text('obstacles')->nullable();
            $table->text('follow_up')->nullable();
            $table->string('status')->default('submitted');
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->text('review_note')->nullable();
            $table->timestamp('submitted_at');
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamps();
            $table->unique(['progress_report_id', 'submission_number'], 'report_submission_number_unique');
        });

        Schema::table('supporting_evidence', function (Blueprint $table): void {
            $table->foreignId('submission_id')
                ->nullable()
                ->after('progress_report_id')
                ->constrained('progress_report_submissions')
                ->nullOnDelete();
        });

        DB::table('progress_reports')
            ->whereNotNull('submitted_at')
            ->whereNull('execution_status')
            ->update(['execution_status' => 'Dalam Proses']);

        DB::table('progress_reports')
            ->whereNotNull('submitted_at')
            ->whereIn('status', ['submitted', 'approved', 'changes_requested'])
            ->orderBy('id')
            ->chunkById(100, function ($reports): void {
                foreach ($reports as $report) {
                    $submissionId = DB::table('progress_report_submissions')->insertGetId([
                        'progress_report_id' => $report->id,
                        'submission_number' => 1,
                        'user_id' => $report->user_id,
                        'progress_percentage' => $report->progress_percentage,
                        'execution_status' => $report->execution_status ?? 'Dalam Proses',
                        'achievement_summary' => $report->achievement_summary ?? '',
                        'obstacles' => $report->obstacles,
                        'follow_up' => $report->follow_up,
                        'status' => $report->status,
                        'reviewed_by' => $report->reviewed_by,
                        'review_note' => $report->review_note,
                        'submitted_at' => $report->submitted_at,
                        'reviewed_at' => $report->reviewed_at,
                        'created_at' => $report->created_at,
                        'updated_at' => $report->updated_at,
                    ]);

                    DB::table('supporting_evidence')
                        ->where('progress_report_id', $report->id)
                        ->whereNull('submission_id')
                        ->update(['submission_id' => $submissionId]);
                }
            });

        $incorrectRelatedLinks = DB::table('output_institutions')
            ->join('outputs', 'outputs.id', '=', 'output_institutions.output_id')
            ->join('institutions', 'institutions.id', '=', 'output_institutions.institution_id')
            ->where('outputs.name', 'Rancangan SKKNI bidang Logistik')
            ->where('outputs.source_page', 232)
            ->where('institutions.name', 'Kementerian Perhubungan')
            ->where('output_institutions.role', 'related')
            ->pluck('output_institutions.id');

        DB::table('output_institutions')->whereIn('id', $incorrectRelatedLinks)->delete();
    }

    public function down(): void
    {
        Schema::table('supporting_evidence', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('submission_id');
        });

        Schema::dropIfExists('progress_report_submissions');
        Schema::dropIfExists('output_reporting_schedules');

        Schema::table('progress_reports', function (Blueprint $table): void {
            $table->dropColumn(['execution_status', 'revision_count']);
        });

        Schema::table('reporting_periods', function (Blueprint $table): void {
            $table->dropColumn('month');
        });

        Schema::table('users', function (Blueprint $table): void {
            $table->dropColumn(['must_change_password', 'initial_credentials_issued']);
        });
    }
};
