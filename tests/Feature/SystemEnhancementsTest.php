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
use Illuminate\Support\Facades\Password;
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

    public function test_excel_exports_respect_scope_and_filters(): void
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
        $this->assertStringContainsString(
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            (string) $rekapResponse->headers->get('Content-Type')
        );
        $rekapStrings = $this->extractXlsxSharedStrings($rekapResponse->streamedContent());
        $this->assertStringContainsString('Keluaran Ekspor Satu', $rekapStrings);
        $this->assertStringContainsString('85% (Dalam Proses)', $rekapStrings);
        $this->assertStringNotContainsString('Keluaran Ekspor Dua', $rekapStrings);

        $monevResponse = $this->actingAs($firstOperator)->get(route('monev.export'));
        $monevResponse->assertOk();
        $this->assertStringContainsString(
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            (string) $monevResponse->headers->get('Content-Type')
        );
        $monevStrings = $this->extractXlsxSharedStrings($monevResponse->streamedContent());
        $this->assertStringContainsString('Keluaran Ekspor Satu', $monevStrings);
        $this->assertStringNotContainsString('Keluaran Ekspor Dua', $monevStrings);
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
            ->assertSee('Informasi dan Sumber Data')
            ->assertDontSee('Lini Masa Periode Pelaporan')
            ->assertDontSee('Status Periode Pelaporan Saat Ini');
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

    public function test_password_change_and_reset_log_security_audit_events_and_audit_log_supports_category_and_institution_filters(): void
    {
        $admin = $this->makeAdmin();
        [$output, $institutionA] = $this->makeOutputWithInstitution('Keluaran Audit Keamanan');
        $institutionB = Institution::create(['name' => 'Instansi Pembanding Audit']);
        $operator = $this->makeOperator($institutionA, 'audit-sec');
        $operator->update(['password' => 'Password-Awal-2026', 'must_change_password' => true]);

        $this->actingAs($operator)
            ->post(route('password.change.update'), [
                'current_password' => 'Password-Awal-2026',
                'password' => 'Password-Baru-2026',
                'password_confirmation' => 'Password-Baru-2026',
            ])
            ->assertRedirect(route('dashboard'));

        $this->assertDatabaseHas('audit_events', [
            'user_id' => $operator->id,
            'event' => 'user.password_changed',
            'subject_id' => $operator->id,
        ]);

        auth()->logout();
        $token = Password::broker()->createToken($operator->fresh());
        $this->post(route('password.update'), [
            'token' => $token,
            'email' => $operator->email,
            'password' => 'Password-Reset-2026',
            'password_confirmation' => 'Password-Reset-2026',
        ])->assertRedirect(route('login'));

        $this->assertDatabaseHas('audit_events', [
            'user_id' => $operator->id,
            'event' => 'user.password_reset',
            'subject_id' => $operator->id,
        ]);

        $this->actingAs($admin)
            ->get(route('admin.audit-logs', [
                'category' => 'Keamanan',
                'institution' => $institutionA->id,
            ]))
            ->assertOk()
            ->assertSee('Kata sandi akun diubah')
            ->assertSee('Kata sandi akun direset')
            ->assertSee('Operator K/L · '.$institutionA->name);

        $this->actingAs($admin)
            ->get(route('admin.audit-logs', [
                'category' => 'Keamanan',
                'institution' => $institutionB->id,
            ]))
            ->assertOk()
            ->assertSee('Total 0 entri')
            ->assertDontSee('Kata sandi akun diperbarui sendiri oleh pengguna.');
    }

    public function test_operator_can_submit_for_internal_review_before_final_submission_and_multi_pj_warning_displays_for_admin(): void
    {
        Storage::fake('local');
        [$output, $pjPrimary] = $this->makeOutputWithInstitution('Keluaran Lintas PJ Flowchart');
        $pjSecondary = Institution::create(['name' => 'Kementerian Lain PJ']);
        $relatedInstitution = Institution::create(['name' => 'Instansi Terkait Flowchart']);
        $output->institutions()->attach($pjSecondary->id, ['role' => 'responsible']);
        $output->institutions()->attach($relatedInstitution->id, ['role' => 'related']);

        $admin = $this->makeAdmin();
        $operatorPrimary = $this->makeOperator($pjPrimary, 'pj-primary');
        $operatorRelated = $this->makeOperator($relatedInstitution, 'terkait-review');
        $period = $this->makePeriod($admin, 7);
        $this->makeSchedule($output, $period);

        $this->actingAs($operatorPrimary)->post(route('outputs.reports.store', $output), [
            'reporting_period_id' => $period->id,
            'progress_percentage' => 45,
            'execution_status' => 'Dalam Proses',
            'achievement_summary' => 'Siap direview internal bersama instansi terkait.',
            'action' => 'internal_review',
            'evidence' => UploadedFile::fake()->create('draf-internal.pdf', 50, 'application/pdf'),
        ])->assertRedirect();

        $report = $output->reports()->where('institution_id', $pjPrimary->id)->firstOrFail();
        $this->assertSame('internal_review', $report->status);
        $this->assertDatabaseHas('audit_events', [
            'event' => 'report.internal_review_requested',
            'subject_id' => $report->id,
        ]);

        $this->actingAs($operatorRelated)
            ->get(route('outputs.show', $output))
            ->assertOk()
            ->assertSee('Menunggu Review Internal');

        $this->actingAs($operatorRelated)->post(route('reports.internal-review', $report), [
            'decision' => 'reviewed',
            'review_note' => 'Substansi konsisten, siap diajukan ke Admin Kemenko.',
        ])->assertRedirect();

        $this->actingAs($operatorPrimary)->post(route('outputs.reports.store', $output), [
            'reporting_period_id' => $period->id,
            'progress_percentage' => 50,
            'execution_status' => 'Dalam Proses',
            'achievement_summary' => 'Final setelah review internal.',
            'action' => 'submit',
        ])->assertRedirect();

        $this->assertSame('submitted', $report->fresh()->status);

        $this->actingAs($admin)->post(route('reports.review', [$report, 'approve']))
            ->assertRedirect();

        $this->actingAs($admin)
            ->get(route('outputs.show', $output))
            ->assertOk()
            ->assertSee('Masih ada 1 Penanggung Jawab lain yang kontribusinya belum disetujui pada periode ini')
            ->assertSee($pjSecondary->name);
    }

    public function test_operator_can_report_and_upload_evidence_without_schedule_or_preopened_period(): void
    {
        Storage::fake('local');
        [$output, $institution] = $this->makeOutputWithInstitution('Keluaran Tanpa Deadline');
        $operator = $this->makeOperator($institution, 'tanpa-deadline');
        $admin = $this->makeAdmin();

        $this->assertSame(0, ReportingPeriod::query()->count());
        $this->assertSame(0, OutputReportingSchedule::query()->count());

        $this->actingAs($operator)
            ->get(route('outputs.show', $output))
            ->assertOk()
            ->assertSee('Tetapkan final')
            ->assertSee('Unggah Bukti Dukung')
            ->assertDontSee('mengatur deadline Keluaran');

        $period = ReportingPeriod::query()->where('status', 'open')->orderBy('month')->firstOrFail();

        $this->actingAs($operator)->post(route('outputs.evidence.store', $output), [
            'reporting_period_id' => $period->id,
            'evidence' => UploadedFile::fake()->create('bukti-otomatis.pdf', 30, 'application/pdf'),
            'description' => 'Bukti tanpa menunggu jadwal deadline',
        ])->assertRedirect();

        $this->actingAs($operator)->post(route('outputs.reports.store', $output), [
            'reporting_period_id' => $period->id,
            'progress_percentage' => 60,
            'execution_status' => 'Dalam Proses',
            'achievement_summary' => 'Progres langsung dilaporkan operator K/L.',
            'action' => 'submit',
        ])->assertRedirect();

        $report = $output->reports()->firstOrFail();
        $this->assertSame('submitted', $report->status);

        $this->actingAs($admin)->post(route('reports.review', [$report, 'request-changes']), [
            'review_note' => 'Mohon lengkapi detail capaian.',
        ])->assertRedirect();
        $this->assertSame('changes_requested', $report->fresh()->status);
    }

    public function test_admin_can_publish_and_delete_announcements_on_information_page(): void
    {
        Storage::fake('local');
        $admin = $this->makeAdmin();
        [$output, $institution] = $this->makeOutputWithInstitution('Keluaran Info');
        $operator = $this->makeOperator($institution, 'info-op');

        $this->actingAs($operator)->post(route('informasi.announcements.store'), [
            'title' => 'Tidak Berhak',
            'category' => 'Pemberitahuan',
            'content' => 'Operator tidak bisa upload pengumuman.',
        ])->assertForbidden();

        $this->actingAs($admin)->post(route('informasi.announcements.store'), [
            'title' => 'Rakor Logistik Nasional',
            'category' => 'Berita',
            'content' => 'Seluruh 20 K/L dimohon melengkapi progres bulan berjalan.',
            'attachment' => UploadedFile::fake()->create('undangan-rakor.pdf', 40, 'application/pdf'),
        ])->assertRedirect();

        $announcement = \App\Models\Announcement::query()->firstOrFail();
        Storage::disk('local')->assertExists($announcement->path);

        $this->actingAs($operator)
            ->get(route('informasi'))
            ->assertOk()
            ->assertSee('Rakor Logistik Nasional')
            ->assertSee('Unduh: undangan-rakor.pdf');

        $this->actingAs($operator)
            ->get(route('informasi.announcements.download', $announcement))
            ->assertOk();

        $this->actingAs($operator)
            ->delete(route('informasi.announcements.destroy', $announcement))
            ->assertForbidden();

        $this->actingAs($admin)
            ->delete(route('informasi.announcements.destroy', $announcement))
            ->assertRedirect();

        $this->assertDatabaseMissing('announcements', ['id' => $announcement->id]);
        Storage::disk('local')->assertMissing($announcement->path);
    }

    public function test_user_management_shows_password_status_and_hides_deactivate_and_period_menu(): void
    {
        $admin = $this->makeAdmin();
        $output = Output::create([
            'activity_id' => Activity::create([
                'program_id' => Program::create([
                    'strategy_id' => Strategy::firstOrCreate(['official_number' => 1], ['name' => 'Strategi 1', 'source_page' => 1])->id,
                    'name' => 'Program Uji Pengguna',
                    'source_page' => 1,
                ])->id,
                'official_code' => '1.1.99',
                'name' => 'Kegiatan Uji Pengguna',
                'source_page' => 1,
            ])->id,
            'extraction_key' => 'output-uji-pengguna',
            'name' => 'Keluaran Pengguna',
            'source_page' => 1,
        ]);
        $institution = Institution::create(['name' => 'Badan Nasional Penanggulangan Bencana']);
        $output->institutions()->attach($institution->id, ['role' => 'responsible']);
        $operatorReady = $this->makeOperator($institution, 'bnpb');
        $operatorReady->forceFill([
            'password' => 'OldOperatorPass2026',
            'admin_visible_password' => 'OldOperatorPass2026',
        ])->save();

        $this->actingAs($operatorReady)->post(route('password.change.update'), [
            'current_password' => 'OldOperatorPass2026',
            'password' => 'NewOperatorPass2026',
            'password_confirmation' => 'NewOperatorPass2026',
        ])->assertRedirect(route('dashboard'));

        $this->actingAs($admin)
            ->get(route('admin.users'))
            ->assertOk()
            ->assertSee('NewOperatorPass2026')
            ->assertDontSee('Sinkronkan akun PJ')
            ->assertDontSee('Buat Akun')
            ->assertDontSee('Nonaktifkan')
            ->assertDontSee('Periode Pelaporan');
    }

    public function test_monev_displays_strategy_colors_and_new_status_filters(): void
    {
        $admin = $this->makeAdmin();
        $period = $this->makePeriod($admin, 1, 2026);
        [$outDone, $instDone] = $this->makeOutputWithInstitution('Keluaran Selesai Filter');
        [$outProc, $instProc] = $this->makeOutputWithInstitution('Keluaran Proses Filter');
        [$outFail, $instFail] = $this->makeOutputWithInstitution('Keluaran Tidak Terlaksana Filter');
        [$outNone, $instNone] = $this->makeOutputWithInstitution('Keluaran Belum Disetujui Filter');

        OfficialOutputProgress::create([
            'output_id' => $outDone->id,
            'reporting_period_id' => $period->id,
            'progress_percentage' => 100,
            'execution_status' => 'Terlaksana',
            'decision_note' => 'Selesai',
            'decided_by' => $admin->id,
            'decided_at' => now(),
        ]);
        OfficialOutputProgress::create([
            'output_id' => $outProc->id,
            'reporting_period_id' => $period->id,
            'progress_percentage' => 50,
            'execution_status' => 'Dalam Proses',
            'decision_note' => 'Berjalan',
            'decided_by' => $admin->id,
            'decided_at' => now(),
        ]);
        OfficialOutputProgress::create([
            'output_id' => $outFail->id,
            'reporting_period_id' => $period->id,
            'progress_percentage' => 0,
            'execution_status' => 'Tidak Terlaksana',
            'decision_note' => 'Batal',
            'decided_by' => $admin->id,
            'decided_at' => now(),
        ]);

        $this->actingAs($admin)->get(route('monev'))
            ->assertOk()
            ->assertSee('strategy-card-1')
            ->assertSee('Belum Disetujui')
            ->assertSee('Dalam Proses')
            ->assertSee('Terlaksana')
            ->assertSee('Tidak Terlaksana');

        $this->get(route('monev', ['status' => 'terlaksana']))
            ->assertOk()
            ->assertSee('<td>Keluaran Selesai Filter</td>', false)
            ->assertDontSee('<td>Keluaran Proses Filter</td>', false)
            ->assertDontSee('<td>Keluaran Belum Disetujui Filter</td>', false);

        $this->get(route('monev', ['status' => 'belum_disetujui']))
            ->assertOk()
            ->assertSee('<td>Keluaran Belum Disetujui Filter</td>', false)
            ->assertDontSee('<td>Keluaran Selesai Filter</td>', false);

        $this->get(route('monev', ['status' => 'tidak_terlaksana']))
            ->assertOk()
            ->assertSee('<td>Keluaran Tidak Terlaksana Filter</td>', false)
            ->assertDontSee('<td>Keluaran Selesai Filter</td>', false);
    }

    public function test_database_seeder_provisions_starter_periods_and_twenty_ready_operator_accounts(): void
    {
        $this->seed(\Database\Seeders\DatabaseSeeder::class);

        $this->assertSame(48, ReportingPeriod::query()->whereIn('year', [2026, 2027, 2028, 2029])->where('status', 'open')->count());
        $this->assertSame(1, User::query()->where('role', 'admin')->count());
        $this->assertSame(20, User::query()->where('role', 'operator')->where('is_active', true)->count());
        $this->assertSame(20, User::query()->where('role', 'operator')->where('credentials_ready', true)->where('initial_credentials_issued', true)->count());
        $this->assertSame(20, User::query()->where('role', 'operator')->whereNotNull('admin_visible_password')->count());
    }

    private function extractXlsxSharedStrings(string $binary): string
    {
        $tmpPath = tempnam(sys_get_temp_dir(), 'test_xlsx_');
        file_put_contents($tmpPath, $binary);

        $zip = new \ZipArchive;
        $opened = $zip->open($tmpPath);
        $this->assertTrue($opened === true, 'Respons bukan arsip XLSX yang valid.');

        $sharedStrings = $zip->getFromName('xl/sharedStrings.xml') ?: '';
        $sheetXml = $zip->getFromName('xl/worksheets/sheet1.xml') ?: '';
        $zip->close();
        @unlink($tmpPath);

        return strip_tags($sharedStrings.' '.$sheetXml);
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
