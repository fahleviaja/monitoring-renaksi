<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('progress_reports', function (Blueprint $table): void {
            $table->dropUnique('progress_reports_output_id_reporting_period_id_unique');
            $table->foreignId('institution_id')->nullable()->after('user_id')->constrained()->nullOnDelete();
            $table->unique(
                ['output_id', 'reporting_period_id', 'institution_id'],
                'progress_reports_output_period_institution_unique'
            );
        });

        DB::table('progress_reports')
            ->whereNull('institution_id')
            ->orderBy('id')
            ->chunkById(100, function ($reports): void {
                foreach ($reports as $report) {
                    $institutionId = DB::table('users')
                        ->where('id', $report->user_id)
                        ->value('institution_id');

                    if (! $institutionId || ! DB::table('output_institutions')
                        ->where('output_id', $report->output_id)
                        ->where('institution_id', $institutionId)
                        ->where('role', 'responsible')
                        ->exists()) {
                        continue;
                    }

                    DB::table('progress_reports')
                        ->where('id', $report->id)
                        ->update(['institution_id' => $institutionId]);
                }
            });

        Schema::create('official_output_progress', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('output_id')->constrained()->cascadeOnDelete();
            $table->foreignId('reporting_period_id')->constrained()->restrictOnDelete();
            $table->foreignId('source_report_id')->nullable()->constrained('progress_reports')->nullOnDelete();
            $table->unsignedTinyInteger('progress_percentage');
            $table->string('execution_status');
            $table->text('decision_note')->nullable();
            $table->foreignId('decided_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('decided_at')->nullable();
            $table->timestamps();
            $table->unique(['output_id', 'reporting_period_id'], 'official_output_period_unique');
        });

        DB::table('progress_reports')
            ->where('status', 'approved')
            ->orderBy('id')
            ->chunkById(100, function ($reports): void {
                foreach ($reports as $report) {
                    DB::table('official_output_progress')->insert([
                        'output_id' => $report->output_id,
                        'reporting_period_id' => $report->reporting_period_id,
                        'source_report_id' => $report->id,
                        'progress_percentage' => $report->progress_percentage,
                        'execution_status' => $report->execution_status ?? 'Dalam Proses',
                        'decision_note' => 'Progres laporan lama yang telah disetujui; dipertahankan saat migrasi.',
                        'decided_by' => $report->reviewed_by,
                        'decided_at' => $report->reviewed_at ?? $report->submitted_at ?? $report->created_at,
                        'created_at' => $report->created_at,
                        'updated_at' => $report->updated_at,
                    ]);
                }
            });
    }

    public function down(): void
    {
        $hasOfficialDecisions = DB::table('official_output_progress')->exists();
        $hasMultipleContributions = DB::table('progress_reports')
            ->select(['output_id', 'reporting_period_id'])
            ->groupBy('output_id', 'reporting_period_id')
            ->havingRaw('COUNT(*) > 1')
            ->exists();

        if ($hasOfficialDecisions || $hasMultipleContributions) {
            throw new RuntimeException(
                'Rollback dibatalkan agar keputusan progres resmi atau kontribusi PJ tidak hilang.'
            );
        }

        Schema::dropIfExists('official_output_progress');

        Schema::table('progress_reports', function (Blueprint $table): void {
            $table->dropUnique('progress_reports_output_period_institution_unique');
            $table->dropConstrainedForeignId('institution_id');
            $table->unique(['output_id', 'reporting_period_id']);
        });
    }
};
