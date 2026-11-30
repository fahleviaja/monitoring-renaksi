<?php

namespace Tests\Feature;

use App\Models\Activity;
use App\Models\Institution;
use App\Models\OfficialOutputProgress;
use App\Models\Output;
use App\Models\OutputDiscussion;
use App\Models\OutputReportingSchedule;
use App\Models\Program;
use App\Models\ReportingPeriod;
use App\Models\Strategy;
use App\Models\User;
use Database\Seeders\PerpresMasterSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class SystemEnhancementsTest extends TestCase
{
    use RefreshDatabase;

    public function test_dashboard_donut_includes_yellow_segment_and_indonesian_event_labels(): void
    {
        $admin = $this->makeAdmin();
        [$output, $institution] = $this->makeOutputWithInstitution('Keluaran Belum Terlaksana');
        $operator = $this->makeOperator($institution);
        $period = $this->makePeriod($admin, 1);
        $this->makeSchedule($output, $period);

        Storage::fake('local');
        $this->actingAs($operator)->post(route('outputs.reports.store', $output), [
            'reporting_period_id' => $period->id,
            'progress_percentage' => 0,
            'execution_status' => 'Belum Terlaksana',
            'achievement_summary' => 'Belum dimulai karena menunggu regulasi.',
            'action' => 'submit',
            'evidence' => UploadedFile::fake()->create('justifikasi.pdf', 10, 'application/pdf'),
        ])->assertRedirect()->assertSessionHas('active_tab', 'tab-update');

        $report = $output->reports()->firstOrFail();
        $this->actingAs($admin)->post(route('reports.review', [$report, 'approve']))
            ->assertRedirect()
            ->assertSessionHas('active_tab', 'tab-riwayat');
        $this->post(route('outputs.official-progress.store', [$output, $period]), [
            'progress_percentage' => 0,
            'execution_status' => 'Belum Terlaksana',
            'decision_note' => 'Ditetapkan sesuai laporan PJ.',
        ])->assertRedirect()->assertSessionHas('active_tab', 'tab-riwayat');

        $this->actingAs($admin)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('#EAB308', false)
            ->assertSee('Progres resmi ditetapkan')
            ->assertDontSee('official progress decided');
    }

    public function test_inline_evidence_submission_and_preview_and_discussion_deletion(): void
    {
        [$output, $institution] = $this->makeOutputWithInstitution('Keluaran Upload Langsung');
        $operator = $this->makeOperator($institution);
        $admin = $this->makeAdmin();
        $period = $this->makePeriod($admin, 2);
        $this->makeSchedule($output, $period);
        Storage::fake('local');

        $this->actingAs($operator)->post(route('outputs.reports.store', $output), [
            'reporting_period_id' => $period->id,
            'progress_percentage' => 50,
            'execution_status' => 'Dalam Proses',
            'achievement_summary' => 'Laporan beserta lampiran dalam satu langkah.',
            'action' => 'submit',
            'evidence' => UploadedFile::fake()->create('bukti-langsung.pdf', 15, 'application/pdf'),
        ])->assertRedirect()->assertSessionHas('active_tab', 'tab-update');

        $report = $output->reports()->firstOrFail();
        $this->assertSame('submitted', $report->status);
        $evidence = $report->evidence()->firstOrFail();

        $previewResponse = $this->get(route('evidence.download', [$evidence, 'preview' => 1]));
        $previewResponse->assertOk();
        $this->assertStringContainsString('inline', (string) $previewResponse->headers->get('Content-Disposition'));

        $this->post(route('outputs.discussion.store', $output), [
            'message' => 'Komentar sementara',
            'document' => UploadedFile::fake()->create('catatan.pdf', 8, 'application/pdf'),
        ])->assertRedirect()->assertSessionHas('active_tab', 'tab-diskusi');

        $discussion = OutputDiscussion::query()->firstOrFail();
        Storage::disk('local')->assertExists($discussion->path);

        $this->delete(route('outputs.discussion.destroy', $discussion))
            ->assertRedirect()
            ->assertSessionHas('active_tab', 'tab-diskusi');

        $this->assertDatabaseMissing('output_discussions', ['id' => $discussion->id]);
        Storage::disk('local')->assertMissing($discussion->path);
    }

    public function test_csv_exports_respect_scope_and_filters(): void
    {
        $admin = $this->makeAdmin();
        [$firstOutput, $firstInst] = $this->makeOutputWithInstitution('Keluaran Ekspor Satu');
        [$secondOutput, $secondInst] = $this->makeOutputWithInstitution('Keluaran Ekspor Dua');
        $firstOperator = $this->makeOperator($firstInst, 'op1');
        $period = $this->makePeriod($admin, 3, year: 2026);
        OfficialOutputProgress::create([
            'output_id' => $firstOutput->id,
            'reporting_period_id' => $period->id,
            'progress_percentage' => 85,
            'execution_status' => 'Dalam Proses',
            'decision_note' => 'Progres resmi ekspor.',
            'decided_by' => $admin->id,
            'decided_at' => now(),
        ]);

        $rekapResponse = $this->actingAs($firstOperator)->get(route('rekap.export', ['year' => 2026]));
        $rekapResponse->assertOk();
        $rekapCsv = $rekapResponse->streamedContent();
        $this->assertStringContainsString('Keluaran Ekspor Satu', $rekapCsv);
        $this->assertStringContainsString('85% (Dalam Proses)', $rekapCsv);
        $this->assertStringNotContainsString('Keluaran Ekspor Dua', $rekapCsv);

        $monevResponse = $this->actingAs($firstOperator)->get(route('monev.export'));
        $monevResponse->assertOk();
        $monevCsv = $monevResponse->streamedContent();
        $this->assertStringContainsString('Keluaran Ekspor Satu', $monevCsv);
        $this->assertStringNotContainsString('Keluaran Ekspor Dua', $monevCsv);
    }

    public function test_bulk_schedule_empty_period_deletion_and_audit_log_page(): void
    {
        $this->seed(PerpresMasterSeeder::class);
        $admin = $this->makeAdmin();
        $period = $this->makePeriod($admin, 4, year: 2027);
        $emptyPeriod = $this->makePeriod($admin, 5, year: 2027);

        $this->actingAs($admin)->post(route('admin.periods.bulk-schedule', $period), [
            'due_at' => now()->addDays(5)->format('Y-m-d H:i:s'),
            'max_revisions' => 2,
            'revision_deadline_at' => now()->addDays(10)->format('Y-m-d H:i:s'),
            'scope' => 'missing_only',
        ])->assertRedirect();

        $responsibleOutputCount = Output::query()
            ->whereHas('institutions', fn ($q) => $q->where('output_institutions.role', 'responsible'))
            ->count();
        $this->assertSame($responsibleOutputCount, OutputReportingSchedule::query()->where('reporting_period_id', $period->id)->count());

        $this->delete(route('admin.periods.destroy', $emptyPeriod))->assertRedirect();
        $this->assertDatabaseMissing('reporting_periods', ['id' => $emptyPeriod->id]);

        $this->get(route('admin.audit-logs'))
            ->assertOk()
            ->assertSee('Deadline Keluaran diatur massal')
            ->assertSee('Periode pelaporan dihapus')
            ->assertDontSee('"credentials_ready"')
            ->assertDontSee('"institution_id"');

        $kemenhub = Institution::query()->where('name', 'Kementerian Perhubungan')->first();
        if ($kemenhub) {
            \App\Models\AuditEvent::create([
                'user_id' => $admin->id,
                'event' => 'user.operator_credentials_issued',
                'subject_type' => User::class,
                'subject_id' => 99999,
                'before' => ['credentials_ready' => false],
                'after' => ['institution_id' => $kemenhub->id, 'is_active' => true, 'credentials_ready' => true],
            ]);

            $this->get(route('admin.audit-logs'))
                ->assertOk()
                ->assertSee('Kredensial operator diterbitkan')
                ->assertSee('Kementerian Perhubungan')
                ->assertSee('Status akun: Aktif')
                ->assertDontSee('credentials_ready')
                ->assertDontSee('institution_id')
                ->assertDontSee('User #99999');
        }

        $this->get(route('informasi'))
            ->assertOk()
            ->assertSee('Periode Terbuka');
    }

    public function test_viewer_role_has_read_only_access_across_outputs_and_cannot_mutate(): void
    {
        [$output, $institution] = $this->makeOutputWithInstitution('Keluaran Pimpinan');
        $admin = $this->makeAdmin();

        $this->actingAs($admin)->post(route('admin.users.store'), [
            'name' => 'Pimpinan Kemenko',
            'email' => 'pimpinan@kemenko.go.id',
            'role' => 'viewer',
            'institution_id' => '',
            'password' => 'Pimpinan-Password-2026',
            'password_confirmation' => 'Pimpinan-Password-2026',
        ])->assertRedirect();

        $viewer = User::query()->where('email', 'pimpinan@kemenko.go.id')->firstOrFail();
        $this->assertSame('viewer', $viewer->role);

        $this->actingAs($viewer)->get(route('dashboard'))->assertOk();
        $this->get(route('monev'))->assertOk()->assertSee('Keluaran Pimpinan');
        $this->get(route('rekap'))->assertOk()->assertSee('Keluaran Pimpinan');
        $this->get(route('outputs.show', $output))->assertOk();

        $this->post(route('outputs.reports.store', $output), [])->assertForbidden();
        $this->post(route('outputs.discussion.store', $output), ['message' => 'Tidak boleh'])->assertForbidden();
        $this->get(route('admin.users'))->assertForbidden();
        $this->get(route('admin.audit-logs'))->assertForbidden();
    }

    private function makeAdmin(): User
    {
        return User::create([
            'name' => 'Admin Test',
            'email' => 'admin-enh@example.test',
            'password' => 'Admin-Password-2026',
            'role' => 'admin',
            'is_active' => true,
        ]);
    }

    private function makeOperator(Institution $institution, string $prefix = 'op'): User
    {
        return User::create([
            'name' => 'Operator '.$prefix,
            'email' => $prefix.'@example.test',
            'password' => 'Operator-Password-2026',
            'role' => 'operator',
            'institution_id' => $institution->id,
            'is_active' => true,
            'credentials_ready' => true,
            'initial_credentials_issued' => true,
        ]);
    }

    public function test_operator_can_upload_evidence_with_description_directly_from_bukti_tab(): void
    {
        Storage::fake('local');
        [$output, $institution] = $this->makeOutputWithInstitution('Keluaran Bukti Langsung');
        $admin = $this->makeAdmin();
        $operator = $this->makeOperator($institution, 'bukti-langsung');
        $period = $this->makePeriod($admin, 6);
        $this->makeSchedule($output, $period);

        $this->actingAs($operator)
            ->get(route('outputs.show', $output))
            ->assertOk()
            ->assertSee('Unggah Bukti Dukung')
            ->assertSee('Keterangan bukti dukung');

        $this->actingAs($operator)->post(route('outputs.evidence.store', $output), [
            'reporting_period_id' => $period->id,
            'evidence' => UploadedFile::fake()->create('sk-tim.pdf', 120, 'application/pdf'),
            'description' => 'SK Tim Koordinasi Logistik',
        ])->assertRedirect();

        $this->assertDatabaseHas('supporting_evidence', [
            'original_name' => 'sk-tim.pdf',
            'description' => 'SK Tim Koordinasi Logistik',
        ]);

        $this->actingAs($operator)
            ->get(route('outputs.show', $output))
            ->assertOk()
            ->assertSee('SK Tim Koordinasi Logistik');

        $this->actingAs($admin)
            ->get(route('admin.audit-logs'))
            ->assertOk()
            ->assertSee('Keterangan: SK Tim Koordinasi Logistik');
    }

    private function makeOutputWithInstitution(string $name): array
    {
        $strategy = Strategy::firstOrCreate(['official_number' => 1], ['name' => 'Strategi 1', 'source_page' => 1]);
        $program = Program::firstOrCreate(['strategy_id' => $strategy->id, 'name' => 'Program Uji'], ['source_page' => 1]);
        $activity = Activity::create([
            'program_id' => $program->id,
            'official_code' => '1.1.'.random_int(10, 99),
            'name' => 'Kegiatan '.$name,
            'source_page' => 1,
        ]);
        $output = Output::create([
            'activity_id' => $activity->id,
            'extraction_key' => sha1($name.microtime()),
            'name' => $name,
            'source_page' => 1,
        ]);
        $institution = Institution::create(['name' => 'Instansi '.$name]);
        $output->institutions()->attach($institution->id, ['role' => 'responsible']);

        return [$output, $institution];
    }

    private function makePeriod(User $admin, int $month, int $year = 2026): ReportingPeriod
    {
        return ReportingPeriod::create([
            'name' => 'Bulan '.$month,
            'year' => $year,
            'month' => $month,
            'status' => 'open',
            'created_by' => $admin->id,
        ]);
    }

    private function makeSchedule(Output $output, ReportingPeriod $period): OutputReportingSchedule
    {
        return OutputReportingSchedule::create([
            'output_id' => $output->id,
            'reporting_period_id' => $period->id,
            'due_at' => now()->addDays(5),
            'max_revisions' => 2,
            'revision_deadline_at' => now()->addDays(10),
        ]);
    }
}
