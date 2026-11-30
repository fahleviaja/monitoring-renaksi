<?php

namespace Tests\Feature;

use App\Models\Activity;
use App\Models\Institution;
use App\Models\OfficialOutputProgress;
use App\Models\Output;
use App\Models\OutputDiscussion;
use App\Models\OutputReportingSchedule;
use App\Models\Program;
use App\Models\ProgressReport;
use App\Models\ProgressReportSubmission;
use App\Models\ReportingPeriod;
use App\Models\Strategy;
use App\Models\User;
use App\Services\MonitoringData;
use Database\Seeders\PerpresMasterSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class MonitoringAuthorizationTest extends TestCase
{
    use RefreshDatabase;

    public function test_pj_and_related_relations_grant_scoped_access_with_different_actions(): void
    {
        $first = Institution::create(['name' => 'K/L Pertama']);
        $second = Institution::create(['name' => 'K/L Kedua']);
        $relatedOnly = Institution::create(['name' => 'K/L Terkait']);
        $sharedOutput = $this->makeOutput('Keluaran PJ Bersama');
        $secondOutput = $this->makeOutput('Keluaran PJ Kedua');
        $relatedOutput = $this->makeOutput('Keluaran Terkait');
        $sharedOutput->institutions()->attach($first->id, ['role' => 'responsible']);
        $sharedOutput->institutions()->attach($second->id, ['role' => 'responsible']);
        $sharedOutput->institutions()->attach($relatedOnly->id, ['role' => 'related']);
        $secondOutput->institutions()->attach($second->id, ['role' => 'responsible']);
        $relatedOutput->institutions()->attach($relatedOnly->id, ['role' => 'related']);
        $operator = $this->makeOperator($first, 'first');
        $relatedOperator = $this->makeOperator($relatedOnly, 'related');

        $visible = app(MonitoringData::class)->outputsFor($operator);
        $this->assertSame([$sharedOutput->id], $visible->pluck('id')->all());
        $this->assertSame(1, $visible->count());
        $relatedVisible = app(MonitoringData::class)->outputsFor($relatedOperator);
        $this->assertEqualsCanonicalizing(
            [$sharedOutput->id, $relatedOutput->id],
            $relatedVisible->pluck('id')->all(),
        );
        $this->actingAs($operator)
            ->get(route('outputs.show', $sharedOutput))
            ->assertOk();
        $this->get(route('outputs.show', $secondOutput))->assertForbidden();
        $this->get(route('outputs.show', $relatedOutput))->assertForbidden();
        $this->actingAs($relatedOperator)
            ->get(route('outputs.show', $relatedOutput))
            ->assertOk()
            ->assertSee('Diskusi Internal Keluaran')
            ->assertSee('Laporan progres resmi hanya dikirim oleh Penanggung Jawab');

        $this->post(route('outputs.reports.store', $relatedOutput), [])->assertForbidden();
        Storage::fake('local');
        $this->post(route('outputs.discussion.store', $relatedOutput), [
            'message' => 'Masukan instansi terkait.',
            'document' => UploadedFile::fake()->create('masukan.pdf', 12, 'application/pdf'),
        ])->assertRedirect();
        $discussion = OutputDiscussion::query()->firstOrFail();
        $this->assertSame($relatedOutput->id, $discussion->output_id);
        $this->assertDatabaseHas('audit_events', [
            'event' => 'output.discussion_posted',
            'subject_id' => $discussion->id,
            'user_id' => $relatedOperator->id,
        ]);
        $this->get(route('outputs.discussion.download', $discussion))->assertOk();

        $this->actingAs($operator)
            ->post(route('outputs.discussion.store', $relatedOutput), ['message' => 'Akses lintas keluaran.'])
            ->assertForbidden();
    }

    public function test_admin_can_access_unrelated_outputs_and_operator_kemenko_can_submit_as_pj(): void
    {
        $output = $this->makeOutput('Keluaran lintas cakupan admin');
        $kemenko = Institution::create(['name' => 'Kementerian Koordinator Bidang Perekonomian']);
        $output->institutions()->attach($kemenko->id, ['role' => 'responsible']);
        $unrelatedOutput = $this->makeOutput('Keluaran di luar cakupan Kemenko');
        $unrelatedInstitution = Institution::create(['name' => 'Kementerian Keuangan']);
        $unrelatedOutput->institutions()->attach($unrelatedInstitution->id, ['role' => 'responsible']);
        $admin = $this->makeAdmin();
        $period = $this->makePeriod($admin, 5);
        $this->makeSchedule($output, $period);
        $this->makeSchedule($unrelatedOutput, $period);
        $operator = $this->makeOperator($kemenko, 'operator-kemenko');
        $unrelatedOperator = $this->makeOperator($unrelatedInstitution, 'operator-keuangan');
        $unrelatedReport = ProgressReport::create([
            'output_id' => $unrelatedOutput->id,
            'reporting_period_id' => $period->id,
            'institution_id' => $unrelatedInstitution->id,
            'user_id' => $unrelatedOperator->id,
            'progress_percentage' => 12,
            'execution_status' => 'Dalam Proses',
            'achievement_summary' => 'Draf laporan Kementerian Keuangan.',
            'status' => 'draft',
        ]);
        Storage::fake('local');

        $this->actingAs($admin)->get(route('outputs.show', $output))
            ->assertOk()
            ->assertSee('Penetapan Progres Resmi Keluaran');
        $this->get(route('outputs.show', $unrelatedOutput))->assertOk();
        $this->assertTrue(app(MonitoringData::class)->outputsFor($admin)->contains('id', $unrelatedOutput->id));
        $this->get(route('outputs.show', $unrelatedOutput))
            ->assertOk()
            ->assertSee('kelola bukti draf/revisi');
        $this->post(route('reports.evidence.store', $unrelatedReport), [
            'evidence' => UploadedFile::fake()->create('bukti-admin.pdf', 12, 'application/pdf'),
        ])->assertRedirect();
        $this->assertDatabaseHas('supporting_evidence', [
            'progress_report_id' => $unrelatedReport->id,
            'uploaded_by' => $admin->id,
        ]);
        $this->actingAs($operator)->get(route('outputs.show', $output))
            ->assertOk()
            ->assertSee('Tetapkan final');
        $this->post(route('outputs.reports.store', $output), [
            'reporting_period_id' => $period->id,
            'progress_percentage' => 28,
            'execution_status' => 'Dalam Proses',
            'achievement_summary' => 'Kontribusi operator Kemenko sebagai PJ.',
            'action' => 'draft',
        ])->assertRedirect();
        $this->assertDatabaseHas('progress_reports', [
            'output_id' => $output->id,
            'institution_id' => $kemenko->id,
            'user_id' => $operator->id,
            'status' => 'draft',
        ]);
        $this->actingAs($admin)->post(route('outputs.reports.store', $output), [])->assertForbidden();
    }

    public function test_related_operator_cannot_review_or_set_official_progress(): void
    {
        [$output, $responsible] = $this->makeOutputWithInstitution('Keluaran hak terkait');
        $related = Institution::create(['name' => 'Instansi Terkait Uji']);
        $output->institutions()->attach($related->id, ['role' => 'related']);
        $admin = $this->makeAdmin();
        $period = $this->makePeriod($admin, 6);
        $report = ProgressReport::create([
            'output_id' => $output->id,
            'reporting_period_id' => $period->id,
            'institution_id' => $responsible->id,
            'user_id' => $this->makeOperator($responsible, 'responsible')->id,
            'progress_percentage' => 30,
            'execution_status' => 'Dalam Proses',
            'achievement_summary' => 'Kontribusi PJ.',
            'status' => 'submitted',
            'submitted_at' => now(),
        ]);
        $relatedOperator = $this->makeOperator($related, 'related');
        $responsibleOperator = User::query()->findOrFail($report->user_id);
        $otherPj = Institution::create(['name' => 'PJ lain untuk draf']);
        $output->institutions()->attach($otherPj->id, ['role' => 'responsible']);
        $otherPjOperator = $this->makeOperator($otherPj, 'other-pj');
        $draftReport = ProgressReport::create([
            'output_id' => $output->id,
            'reporting_period_id' => $period->id,
            'institution_id' => $otherPj->id,
            'user_id' => $otherPjOperator->id,
            'progress_percentage' => 15,
            'execution_status' => 'Dalam Proses',
            'achievement_summary' => 'Isi draf yang dapat dilihat Instansi Terkait.',
            'status' => 'draft',
        ]);

        $this->actingAs($relatedOperator)
            ->get(route('outputs.show', $output))
            ->assertOk()
            ->assertSee($draftReport->achievement_summary);
        $this->post(route('reports.review', [$report, 'approve']), ['review_note' => 'setuju'])
            ->assertForbidden();
        $this->post(route('outputs.official-progress.store', [$output, $period]), [
            'progress_percentage' => 30,
            'execution_status' => 'Dalam Proses',
            'decision_note' => 'tidak berwenang',
        ])->assertForbidden();
        $this->assertSame('submitted', $report->fresh()->status);

        Storage::fake('local');
        $draftEvidenceFile = UploadedFile::fake()->create('draft-evidence.pdf', 8, 'application/pdf');
        $draftEvidence = $draftReport->evidence()->create([
            'uploaded_by' => $otherPjOperator->id,
            'original_name' => 'draft-evidence.pdf',
            'disk' => 'local',
            'path' => $draftEvidenceFile->store('renaksi-evidence', 'local'),
            'mime_type' => 'application/pdf',
            'size_bytes' => $draftEvidenceFile->getSize(),
        ]);
        $this->get(route('evidence.download', $draftEvidence))->assertOk();
        $this->post(route('reports.internal-review', $report), [
            'decision' => 'needs_changes',
            'review_note' => 'Mohon lengkapi dukungan internal.',
            'document' => UploadedFile::fake()->create('review-internal.pdf', 12, 'application/pdf'),
        ])->assertRedirect();
        $this->assertSame('submitted', $report->fresh()->status);
        $discussion = OutputDiscussion::query()->firstOrFail();
        $this->assertStringContainsString('Review internal', $discussion->message);
        $this->assertDatabaseHas('audit_events', [
            'event' => 'report.internal_reviewed',
            'subject_type' => ProgressReport::class,
            'subject_id' => $report->id,
            'user_id' => $relatedOperator->id,
        ]);
        $this->get(route('outputs.show', $output))
            ->assertOk()
            ->assertSee('Mohon lengkapi dukungan internal.');

        $this->actingAs($responsibleOperator)
            ->post(route('reports.internal-review', $report), [
                'decision' => 'reviewed',
                'review_note' => 'Sudah ditinjau sebelum pengajuan akhir.',
                'document' => UploadedFile::fake()->create('review-pj.pdf', 12, 'application/pdf'),
            ])->assertRedirect();
        $this->assertSame('submitted', $report->fresh()->status);
        $this->assertSame(2, OutputDiscussion::query()->where('output_id', $output->id)->count());

        $this->actingAs($admin)
            ->post(route('reports.internal-review', $report), [
                'decision' => 'reviewed',
                'review_note' => 'Admin tidak menggunakan review internal.',
            ])->assertForbidden();
    }

    public function test_submissions_require_evidence_and_admin_approval_before_progress_is_official(): void
    {
        [$output, $institution] = $this->makeOutputWithInstitution('Keluaran Pelaporan');
        $operator = $this->makeOperator($institution);
        $admin = $this->makeAdmin();
        $period = $this->makePeriod($admin, 1);
        $this->makeSchedule($output, $period);
        Storage::fake('local');
        $this->actingAs($operator);

        $this->post(route('outputs.reports.store', $output), [
            'reporting_period_id' => $period->id,
            'progress_percentage' => 70,
            'execution_status' => 'Dalam Proses',
            'achievement_summary' => 'Perkembangan aktual untuk bulan ini.',
            'action' => 'submit',
        ])->assertSessionHasErrors('evidence');

        $this->post(route('outputs.reports.store', $output), [
            'reporting_period_id' => $period->id,
            'progress_percentage' => 70,
            'execution_status' => 'Dalam Proses',
            'achievement_summary' => 'Perkembangan aktual untuk bulan ini.',
            'action' => 'draft',
        ])->assertRedirect();
        $report = $output->reports()->firstOrFail();
        $this->post(route('reports.evidence.store', $report), [
            'evidence' => UploadedFile::fake()->create('bukti-januari.pdf', 20, 'application/pdf'),
        ])->assertRedirect();
        $this->post(route('outputs.reports.store', $output), [
            'reporting_period_id' => $period->id,
            'progress_percentage' => 70,
            'execution_status' => 'Dalam Proses',
            'achievement_summary' => 'Perkembangan aktual untuk bulan ini.',
            'action' => 'submit',
        ])->assertRedirect();

        $secondPj = Institution::create(['name' => 'PJ Bersama Lainnya']);
        $output->institutions()->attach($secondPj->id, ['role' => 'responsible']);
        $secondOperator = $this->makeOperator($secondPj, 'second-pj');
        $this->sendReportWithEvidence($secondOperator, $output, $period, 'bukti-pj-kedua.pdf', 80);
        $secondReport = $output->reports()->where('institution_id', $secondPj->id)->firstOrFail();
        $this->actingAs($secondOperator)->get(route('outputs.show', $output))
            ->assertOk()
            ->assertSee('Instansi Keluaran Pelaporan')
            ->assertSee('PJ Bersama Lainnya');
        $this->actingAs($operator)->get(route('outputs.show', $output))
            ->assertOk()
            ->assertSee('PJ Bersama Lainnya');
        $this->actingAs($secondOperator)->get(route('evidence.download', $report->evidence()->firstOrFail()))
            ->assertOk();
        $this->actingAs($secondOperator)->post(route('reports.evidence.store', $report), [
            'evidence' => UploadedFile::fake()->create('bukti-tidak-berhak.pdf', 5, 'application/pdf'),
        ])->assertForbidden();

        $report->refresh();
        $this->assertSame('submitted', $report->status);
        $this->assertSame('Dalam Proses', $report->execution_status);
        $this->assertSame(1, ProgressReportSubmission::query()->where('progress_report_id', $report->id)->count());
        $this->assertSame(1, ProgressReportSubmission::query()->where('progress_report_id', $secondReport->id)->count());
        $this->assertSame($secondPj->id, $secondReport->institution_id);
        $this->assertSame($secondOperator->id, $secondReport->submissions()->firstOrFail()->user_id);
        $this->assertNull(app(MonitoringData::class)->outputsFor($admin)->firstWhere('id', $output->id)->current_progress);
        $this->actingAs($secondOperator)->post(route('outputs.official-progress.store', [$output, $period]), [
            'progress_percentage' => 65,
            'execution_status' => 'Dalam Proses',
            'decision_note' => 'Operator tidak dapat menetapkan nilai resmi.',
        ])->assertForbidden();
        $this->actingAs($admin)->post(route('outputs.official-progress.store', [$output, $period]), [
            'progress_percentage' => 65,
            'execution_status' => 'Dalam Proses',
            'decision_note' => 'Belum seluruh kontribusi PJ diperiksa.',
        ])->assertStatus(409);

        $this->actingAs($admin)
            ->post(route('reports.review', [$report, 'approve']), ['review_note' => 'Diperiksa dan disetujui.'])
            ->assertRedirect();

        $this->assertNull(app(MonitoringData::class)->outputsFor($admin)->firstWhere('id', $output->id)->current_progress);
        $this->actingAs($admin)->post(route('outputs.official-progress.store', [$output, $period]), [
            'progress_percentage' => 65,
            'execution_status' => 'Dalam Proses',
            'decision_note' => 'Kontribusi kedua masih menunggu pemeriksaan.',
        ])->assertStatus(409);
        $this->actingAs($admin)
            ->post(route('reports.review', [$secondReport, 'approve']), ['review_note' => 'Diperiksa dan disetujui.'])
            ->assertRedirect();
        $this->assertNull(app(MonitoringData::class)->outputsFor($admin)->firstWhere('id', $output->id)->current_progress);
        $this->actingAs($admin)->post(route('outputs.official-progress.store', [$output, $period]), [
            'progress_percentage' => 63,
            'execution_status' => 'Dalam Proses',
            'decision_note' => 'Nilai resmi ditetapkan setelah memeriksa kontribusi kedua PJ.',
            'source_report_id' => $secondReport->id,
        ])->assertRedirect();

        $this->assertSame(63, (int) app(MonitoringData::class)->outputsFor($admin)->firstWhere('id', $output->id)->current_progress);
        $this->assertDatabaseHas('progress_report_submissions', [
            'progress_report_id' => $report->id,
            'submission_number' => 1,
            'status' => 'approved',
            'reviewed_by' => $admin->id,
        ]);
        $evidence = $report->evidence()->firstOrFail();
        $this->actingAs($admin)->get(route('evidence.download', $evidence))->assertOk();
        $this->assertDatabaseCount('progress_reports', 2);
        $this->assertDatabaseCount('official_output_progress', 1);
        $this->assertDatabaseHas('official_output_progress', [
            'output_id' => $output->id,
            'reporting_period_id' => $period->id,
            'progress_percentage' => 63,
            'source_report_id' => $secondReport->id,
        ]);
        $this->assertDatabaseCount('audit_events', 9);
    }

    public function test_revision_requires_a_new_evidence_file_and_respects_revision_cap(): void
    {
        [$output, $institution] = $this->makeOutputWithInstitution('Keluaran Revisi');
        $operator = $this->makeOperator($institution);
        $admin = $this->makeAdmin();
        $period = $this->makePeriod($admin, 2);
        $this->makeSchedule($output, $period, maxRevisions: 1);
        Storage::fake('local');
        $this->sendReportWithEvidence($operator, $output, $period, 'bukti-awal.pdf', 40);
        $report = $output->reports()->firstOrFail();

        $this->actingAs($admin)
            ->post(route('reports.review', [$report, 'request-changes']), ['review_note' => 'Tambahkan dokumen pendukung.'])
            ->assertRedirect();
        $this->actingAs($operator)->get(route('outputs.show', $output))->assertOk();
        $this->post(route('outputs.reports.store', $output), [
            'reporting_period_id' => $period->id,
            'progress_percentage' => 55,
            'execution_status' => 'Dalam Proses',
            'achievement_summary' => 'Perkembangan setelah revisi.',
            'action' => 'submit',
        ])->assertSessionHasErrors('evidence');

        $this->post(route('reports.evidence.store', $report), [
            'evidence' => UploadedFile::fake()->create('bukti-revisi.pdf', 25, 'application/pdf'),
        ])->assertRedirect();
        $this->post(route('outputs.reports.store', $output), [
            'reporting_period_id' => $period->id,
            'progress_percentage' => 55,
            'execution_status' => 'Terlaksana',
            'achievement_summary' => 'Perkembangan setelah revisi.',
            'action' => 'submit',
        ])->assertRedirect();

        $report->refresh();
        $this->assertSame(1, $report->revision_count);
        $this->assertSame(2, $report->submissions()->count());
        $this->assertSame(2, $report->evidence()->whereNotNull('submission_id')->count());
        $this->assertSame('changes_requested', $report->submissions()->first()->status);
        $this->assertNull(app(MonitoringData::class)->outputsFor($admin)->firstWhere('id', $output->id)->current_progress);

        $this->actingAs($admin)
            ->post(route('reports.review', [$report, 'request-changes']), ['review_note' => 'Revisi tambahan melampaui batas.'])
            ->assertStatus(409);
    }

    public function test_per_output_deadline_and_revision_window_are_enforced(): void
    {
        [$output, $institution] = $this->makeOutputWithInstitution('Keluaran Deadline');
        $operator = $this->makeOperator($institution);
        $admin = $this->makeAdmin();
        $period = $this->makePeriod($admin, 3);
        $this->makeSchedule($output, $period);
        OutputReportingSchedule::query()
            ->where('output_id', $output->id)
            ->where('reporting_period_id', $period->id)
            ->update(['due_at' => now()->subMinute()]);

        $this->actingAs($operator)->post(route('outputs.reports.store', $output), [
            'reporting_period_id' => $period->id,
            'progress_percentage' => 10,
            'execution_status' => 'Belum Terlaksana',
            'achievement_summary' => 'Terlambat.',
            'action' => 'draft',
        ])->assertForbidden();

        $this->actingAs($admin)->get(route('admin.periods', ['period' => $period->id]))
            ->assertOk()
            ->assertSee($output->name)
            ->assertSee('Deadline laporan awal');
    }

    public function test_revision_submission_is_blocked_after_its_own_deadline(): void
    {
        [$output, $institution] = $this->makeOutputWithInstitution('Keluaran Deadline Revisi');
        $operator = $this->makeOperator($institution);
        $admin = $this->makeAdmin();
        $period = $this->makePeriod($admin, 4);
        $this->makeSchedule($output, $period);
        Storage::fake('local');
        $this->sendReportWithEvidence($operator, $output, $period, 'bukti-awal.pdf', 35);
        $report = $output->reports()->firstOrFail();

        $this->actingAs($admin)
            ->post(route('reports.review', [$report, 'request-changes']), ['review_note' => 'Perlu bukti tambahan.'])
            ->assertRedirect();
        OutputReportingSchedule::query()
            ->where('output_id', $output->id)
            ->where('reporting_period_id', $period->id)
            ->update(['revision_deadline_at' => now()->subMinute()]);

        $this->actingAs($operator)->post(route('outputs.reports.store', $output), [
            'reporting_period_id' => $period->id,
            'progress_percentage' => 40,
            'execution_status' => 'Dalam Proses',
            'achievement_summary' => 'Tidak dapat dikirim setelah deadline revisi.',
            'action' => 'draft',
        ])->assertForbidden();
    }

    public function test_quarterly_recap_shows_each_approved_month_without_calculating_average(): void
    {
        $admin = $this->makeAdmin();
        $output = $this->makeOutput('Keluaran Rekap Triwulan');
        $firstMonth = $this->makePeriod($admin, 1, year: 2026);
        $secondMonth = $this->makePeriod($admin, 2, year: 2026);
        $this->createApprovedReport($output, $admin, $firstMonth, 30, 'Dalam Proses');
        $this->createApprovedReport($output, $admin, $secondMonth, 90, 'Terlaksana');

        $this->actingAs($admin)
            ->get(route('rekap', ['year' => 2026, 'quarter' => 1]))
            ->assertOk()
            ->assertSee('Triwulan 1 2026')
            ->assertSee('30%')
            ->assertSee('90%')
            ->assertSee('Maret')
            ->assertSee('Periode belum dibuat')
            ->assertDontSee('60%')
            ->assertDontSee('Rata-rata');
    }

    public function test_recap_defaults_to_latest_reporting_year_when_requested_year_is_unavailable(): void
    {
        $admin = $this->makeAdmin();
        $olderYear = (int) now()->year - 1;
        $latestYear = (int) now()->year + 1;
        $this->makePeriod($admin, 1, year: $olderYear);
        $this->makePeriod($admin, 1, year: $latestYear);

        $this->actingAs($admin)
            ->get(route('rekap', ['year' => 1900]))
            ->assertOk()
            ->assertViewHas('year', $latestYear)
            ->assertViewHas('years', fn ($years): bool => $years->all() === [$latestYear, $olderYear]);
    }

    public function test_recap_uses_current_year_when_no_reporting_period_exists(): void
    {
        $admin = $this->makeAdmin();

        $this->actingAs($admin)
            ->get(route('rekap'))
            ->assertOk()
            ->assertViewHas('year', (int) now()->year)
            ->assertViewHas('years', fn ($years): bool => $years->all() === [(int) now()->year]);
    }

    public function test_admin_can_create_monthly_period_and_individual_output_deadline(): void
    {
        [$output, $institution] = $this->makeOutputWithInstitution('Keluaran Jadwal');
        $admin = $this->makeAdmin();
        $this->actingAs($admin)->post(route('admin.periods.store'), [
            'name' => 'April Uji',
            'year' => 2027,
            'month' => 4,
            'starts_at' => '2027-04-01',
            'ends_at' => '2027-04-30',
            'status' => 'open',
        ])->assertRedirect();
        $period = ReportingPeriod::query()->where('year', 2027)->where('month', 4)->firstOrFail();
        $dueAt = now()->addDays(4)->format('Y-m-d H:i:s');
        $revisionDeadline = now()->addDays(8)->format('Y-m-d H:i:s');

        $this->post(route('admin.periods.schedule', [$period, $output]), [
            'due_at' => $dueAt,
            'max_revisions' => 2,
            'revision_deadline_at' => $revisionDeadline,
        ])->assertRedirect();

        $this->assertDatabaseHas('output_reporting_schedules', [
            'output_id' => $output->id,
            'reporting_period_id' => $period->id,
            'max_revisions' => 2,
        ]);
        $this->assertDatabaseHas('audit_events', [
            'event' => 'period.output_schedule_changed',
            'user_id' => $admin->id,
        ]);
    }

    public function test_perpres_correction_removes_kemenhub_only_as_related_for_named_output(): void
    {
        $this->seed(PerpresMasterSeeder::class);
        $output = Output::query()->where('name', 'Rancangan SKKNI bidang Logistik')->firstOrFail();
        $kemenhub = Institution::query()->where('name', 'Kementerian Perhubungan')->firstOrFail();

        $this->assertTrue($output->institutions()->where('institutions.id', $kemenhub->id)->wherePivot('role', 'responsible')->exists());
        $this->assertFalse($output->institutions()->where('institutions.id', $kemenhub->id)->wherePivot('role', 'related')->exists());
    }

    public function test_views_render_and_master_hierarchy_is_preserved(): void
    {
        $this->seed(PerpresMasterSeeder::class);
        $admin = $this->makeAdmin();
        $this->actingAs($admin);

        $this->assertDatabaseCount('strategies', 3);
        $this->assertDatabaseCount('sub_strategies', 2);
        $this->assertDatabaseCount('programs', 24);
        $this->assertDatabaseCount('program_targets', 40);
        $this->assertDatabaseCount('activities', 94);
        $this->assertDatabaseCount('outputs', 180);

        foreach ([route('dashboard'), route('informasi'), route('monev'), route('rekap'), route('admin.periods'), route('admin.users')] as $url) {
            $this->get($url)->assertOk();
        }

        $this->get(route('dashboard'))
            ->assertOk()
            ->assertSeeInOrder(['Progres per Strategi', 'Status Keluaran', 'Keluaran PJ dengan Progres Resmi']);
    }

    private function sendReportWithEvidence(User $operator, Output $output, ReportingPeriod $period, string $filename, int $progress): void
    {
        $this->actingAs($operator)->post(route('outputs.reports.store', $output), [
            'reporting_period_id' => $period->id,
            'progress_percentage' => $progress,
            'execution_status' => 'Dalam Proses',
            'achievement_summary' => 'Uraian perkembangan laporan.',
            'action' => 'draft',
        ])->assertRedirect();
        $report = $output->reports()->where('institution_id', $operator->institution_id)->firstOrFail();
        $this->post(route('reports.evidence.store', $report), [
            'evidence' => UploadedFile::fake()->create($filename, 10, 'application/pdf'),
        ])->assertRedirect();
        $this->post(route('outputs.reports.store', $output), [
            'reporting_period_id' => $period->id,
            'progress_percentage' => $progress,
            'execution_status' => 'Dalam Proses',
            'achievement_summary' => 'Uraian perkembangan laporan.',
            'action' => 'submit',
        ])->assertRedirect();
    }

    private function createApprovedReport(Output $output, User $admin, ReportingPeriod $period, int $progress, string $executionStatus): ProgressReport
    {
        $report = $output->reports()->create([
            'reporting_period_id' => $period->id,
            'user_id' => $admin->id,
            'progress_percentage' => $progress,
            'execution_status' => $executionStatus,
            'achievement_summary' => 'Laporan yang sudah disetujui.',
            'status' => 'approved',
            'reviewed_by' => $admin->id,
            'submitted_at' => now(),
            'reviewed_at' => now(),
        ]);
        OfficialOutputProgress::create([
            'output_id' => $output->id,
            'reporting_period_id' => $period->id,
            'source_report_id' => $report->id,
            'progress_percentage' => $progress,
            'execution_status' => $executionStatus,
            'decision_note' => 'Progres resmi uji.',
            'decided_by' => $admin->id,
            'decided_at' => now(),
        ]);
        return $report;
    }

    private function makePeriod(User $admin, int $month, ?int $year = null): ReportingPeriod
    {
        $year ??= (int) now()->year;
        $period = ReportingPeriod::create([
            'name' => 'Bulan '.$month,
            'year' => $year,
            'month' => $month,
            'starts_at' => sprintf('%04d-%02d-01', $year, $month),
            'ends_at' => now()->setYear($year)->setMonth($month)->endOfMonth()->toDateString(),
            'status' => 'open',
            'created_by' => $admin->id,
        ]);
        return $period;
    }

    private function makeSchedule(Output $output, ReportingPeriod $period, int $maxRevisions = 1): OutputReportingSchedule
    {
        return OutputReportingSchedule::create([
            'output_id' => $output->id,
            'reporting_period_id' => $period->id,
            'due_at' => now()->addDays(2),
            'max_revisions' => $maxRevisions,
            'revision_deadline_at' => $maxRevisions > 0 ? now()->addDays(4) : null,
        ]);
    }

    private function makeOutputWithInstitution(string $name): array
    {
        $output = $this->makeOutput($name);
        $institution = Institution::create(['name' => 'Instansi '.$name]);
        $output->institutions()->attach($institution->id, ['role' => 'responsible']);
        return [$output, $institution];
    }

    private function makeOutput(string $name): Output
    {
        $strategy = Strategy::firstOrCreate(
            ['official_number' => 1],
            ['name' => 'Strategi Uji', 'source_page' => 1],
        );
        $program = Program::create([
            'strategy_id' => $strategy->id,
            'name' => 'Program '.$name,
            'source_page' => 1,
        ]);
        $activity = Activity::create([
            'program_id' => $program->id,
            'official_code' => '1.1.'.(Output::count() + 1),
            'name' => 'Kegiatan '.$name,
            'source_page' => 1,
        ]);
        return Output::create([
            'activity_id' => $activity->id,
            'extraction_key' => 'output-'.str_replace(' ', '-', strtolower($name)),
            'name' => $name,
            'source_page' => 1,
        ]);
    }

    private function makeOperator(Institution $institution, string $suffix = 'operator'): User
    {
        return User::create([
            'name' => 'Operator '.$institution->name,
            'email' => $suffix.'-'.strtolower(str_replace(' ', '-', $institution->name)).'@example.test',
            'password' => 'long-enough-password',
            'role' => 'operator',
            'institution_id' => $institution->id,
            'is_active' => true,
        ]);
    }

    private function makeAdmin(): User
    {
        return User::create([
            'name' => 'Admin Kemenko',
            'email' => 'admin-'.User::count().'@example.test',
            'password' => 'Admin-Password-2026',
            'role' => 'admin',
            'is_active' => true,
        ]);
    }
}
