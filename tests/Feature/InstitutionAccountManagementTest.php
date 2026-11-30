<?php

namespace Tests\Feature;

use App\Models\Activity;
use App\Models\Institution;
use App\Models\Output;
use App\Models\Program;
use App\Models\Strategy;
use App\Models\User;
use App\Services\ResponsibleInstitutionAccountProvisioner;
use Database\Seeders\PerpresMasterSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Illuminate\Auth\Notifications\ResetPassword;
use Tests\TestCase;

class InstitutionAccountManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_sync_provisions_one_active_operator_for_each_responsible_institution(): void
    {
        $this->seed(PerpresMasterSeeder::class);
        $result = app(ResponsibleInstitutionAccountProvisioner::class)->sync();

        $this->assertCount(20, $result['created']);
        $this->assertArrayNotHasKey('credentials', $result);
        $this->assertSame(20, User::query()->where('role', 'operator')->where('is_active', true)->count());
        $this->assertSame(20, User::query()->where('role', 'operator')->where('must_change_password', true)->count());
        $this->assertSame(0, User::query()->where('role', 'operator')->where('initial_credentials_issued', true)->count());
        $this->assertDatabaseMissing('users', [
            'institution_id' => Institution::query()->where('name', 'Kementerian Pendidikan Tinggi Sains, dan Teknologi')->value('id'),
            'role' => 'operator',
        ]);
        $kemenko = Institution::query()->where('name', 'Kementerian Koordinator Bidang Perekonomian')->firstOrFail();
        $kemenkoOperator = User::query()->where('institution_id', $kemenko->id)->where('role', 'operator')->firstOrFail();
        $this->assertSame('operator@kemenko.go.id', $kemenkoOperator->email);
        $this->assertTrue($kemenkoOperator->is_active);
        $this->assertSame(9, app(\App\Services\MonitoringData::class)->outputsFor($kemenkoOperator)->count());
        $kemenhub = Institution::query()->where('name', 'Kementerian Perhubungan')->firstOrFail();
        $this->assertSame('operator@kemenhub.go.id', User::query()->where('institution_id', $kemenhub->id)->value('email'));

        $changedUser = User::query()->where('role', 'operator')->firstOrFail();
        $changedUser->update(['must_change_password' => false]);
        $secondSync = app(ResponsibleInstitutionAccountProvisioner::class)->sync();
        $this->assertCount(0, $secondSync['created']);
        $this->assertArrayNotHasKey('credentials', $secondSync);
        $this->assertSame(20, User::query()->where('role', 'operator')->count());
        $this->assertFalse($changedUser->fresh()->must_change_password);
    }

    public function test_sync_normalizes_legacy_email_without_changing_existing_password(): void
    {
        $institution = Institution::create(['name' => 'Kementerian Perhubungan']);
        $output = $this->makeOutput('Keluaran Operator Lama');
        $output->institutions()->attach($institution->id, ['role' => 'responsible']);
        $operator = User::create([
            'name' => 'Operator Lama',
            'email' => 'legacy-operator@example.test',
            'password' => 'Old-Operator-Password',
            'role' => 'operator',
            'institution_id' => $institution->id,
            'is_active' => true,
            'must_change_password' => true,
            'initial_credentials_issued' => true,
        ]);
        $passwordHash = $operator->fresh()->password;

        $result = app(ResponsibleInstitutionAccountProvisioner::class)->sync();

        $this->assertArrayNotHasKey('credentials', $result);
        $this->assertTrue($operator->fresh()->initial_credentials_issued);
        $this->assertSame($passwordHash, $operator->fresh()->password);
        $this->assertSame('operator@kemenhub.go.id', $operator->fresh()->email);
        $this->post(route('login'), [
            'email' => $operator->fresh()->email,
            'password' => 'Old-Operator-Password',
        ])->assertRedirect(route('dashboard'))
            ->assertSessionHas('password_reminder', true);
    }

    public function test_operator_can_dismiss_initial_password_reminder_and_change_password_voluntarily(): void
    {
        $institution = Institution::create(['name' => 'Badan Nasional Sertifikasi Profesi']);
        $output = $this->makeOutput();
        $output->institutions()->attach($institution->id, ['role' => 'responsible']);
        $operator = User::create([
            'name' => 'Operator BNSP',
            'email' => 'operator@bnsp.go.id',
            'password' => 'Initial-Operator-2026',
            'role' => 'operator',
            'institution_id' => $institution->id,
            'is_active' => true,
            'credentials_ready' => true,
            'must_change_password' => true,
            'initial_credentials_issued' => true,
        ]);

        $this->assertTrue($operator->is_active);
        $this->assertTrue($operator->credentials_ready);
        $this->assertTrue($operator->must_change_password);
        $this->post(route('login'), [
            'email' => $operator->email,
            'password' => 'Initial-Operator-2026',
        ])->assertRedirect(route('dashboard'))
            ->assertSessionHas('password_reminder', true);

        $this->get(route('dashboard'))->assertOk()->assertSee('Kata sandi awal atau sementara masih digunakan');
        $this->post(route('password.change.update'), [
            'current_password' => 'Initial-Operator-2026',
            'password' => 'Changed-Operator-2026',
            'password_confirmation' => 'Changed-Operator-2026',
        ])->assertRedirect(route('dashboard'));

        $operator->refresh();
        $this->assertFalse($operator->must_change_password);
        $this->get(route('dashboard'))->assertOk();
    }

    public function test_password_reset_uses_hashed_expiring_token_and_activates_unissued_login(): void
    {
        config(['mail.smtp_ready' => true]);
        Notification::fake();
        $operator = User::create([
            'name' => 'Operator',
            'email' => 'operator@kemenhub.go.id',
            'password' => 'Unissued-Password-2026',
            'role' => 'operator',
            'is_active' => true,
            'credentials_ready' => false,
            'initial_credentials_issued' => false,
        ]);

        $this->get(route('password.request'))->assertOk();
        $this->post(route('password.email'), ['email' => $operator->email])
            ->assertSessionHas('status');
        Notification::assertSentTo($operator, ResetPassword::class);

        $token = Notification::sent($operator, ResetPassword::class)->first()->token;
        $storedToken = \DB::table('password_reset_tokens')->where('email', $operator->email)->value('token');
        $this->assertNotSame($token, $storedToken);
        $this->post(route('password.update'), [
            'token' => $token,
            'email' => $operator->email,
            'password' => 'Reset-Operator-2026',
            'password_confirmation' => 'Reset-Operator-2026',
        ])->assertRedirect(route('login'));

        $operator->refresh();
        $this->assertTrue(Hash::check('Reset-Operator-2026', $operator->password));
        $this->assertTrue($operator->initial_credentials_issued);
        $this->assertTrue($operator->credentials_ready);
        $this->assertFalse($operator->must_change_password);
    }

    public function test_password_reset_does_not_claim_email_delivery_without_smtp(): void
    {
        config(['mail.smtp_ready' => false]);
        Notification::fake();
        $operator = User::create([
            'name' => 'Operator',
            'email' => 'operator@example.test',
            'password' => 'Operator-Password-2026',
            'role' => 'operator',
            'is_active' => true,
        ]);

        $this->post(route('password.email'), ['email' => $operator->email])
            ->assertSessionHasErrors('email')
            ->assertDontSee('tautan reset akan dikirim');
        Notification::assertNothingSent();
    }

    public function test_operator_cannot_read_outputs_outside_its_institution_but_related_can_view_only(): void
    {
        $firstInstitution = Institution::create(['name' => 'K/L Pertama']);
        $secondInstitution = Institution::create(['name' => 'K/L Kedua']);
        $relatedInstitution = Institution::create(['name' => 'K/L Terkait Saja']);
        $firstOutput = $this->makeOutput('Keluaran Pertama');
        $secondOutput = $this->makeOutput('Keluaran Kedua');
        $relatedOutput = $this->makeOutput('Keluaran Terkait');
        $firstOutput->institutions()->attach($firstInstitution->id, ['role' => 'responsible']);
        $secondOutput->institutions()->attach($secondInstitution->id, ['role' => 'responsible']);
        $relatedOutput->institutions()->attach($relatedInstitution->id, ['role' => 'related']);
        $operator = User::create([
            'name' => 'Operator Pertama',
            'email' => 'first@example.test',
            'password' => 'long-enough-password',
            'role' => 'operator',
            'institution_id' => $firstInstitution->id,
            'is_active' => true,
        ]);
        $relatedOperator = User::create([
            'name' => 'Operator Terkait',
            'email' => 'related@example.test',
            'password' => 'long-enough-password',
            'role' => 'operator',
            'institution_id' => $relatedInstitution->id,
            'is_active' => true,
        ]);

        $this->actingAs($operator)
            ->get(route('outputs.show', $firstOutput))
            ->assertOk();
        $this->get(route('outputs.show', $secondOutput))->assertForbidden();
        $this->get(route('outputs.show', $relatedOutput))->assertForbidden();
        $this->actingAs($relatedOperator)
            ->get(route('outputs.show', $relatedOutput))
            ->assertOk()
            ->assertSee('Diskusi Internal Keluaran');
        $this->post(route('outputs.reports.store', $relatedOutput), [])->assertForbidden();
    }

    public function test_admin_manually_resets_another_users_password_without_smtp(): void
    {
        config(['mail.smtp_ready' => false]);
        Notification::fake();
        $admin = User::create([
            'name' => 'Admin',
            'email' => 'admin@example.test',
            'password' => 'Admin-Password-2026',
            'role' => 'admin',
            'is_active' => true,
        ]);
        $operator = User::create([
            'name' => 'Operator',
            'email' => 'operator@example.test',
            'password' => 'Operator-Password-2026',
            'role' => 'operator',
            'is_active' => true,
            'credentials_ready' => true,
        ]);

        $this->actingAs($admin)
            ->post(route('admin.users.toggle', $admin))
            ->assertStatus(422);
        $oldHash = $operator->password;
        $this->post(route('admin.users.reset-password', $operator), [
            'password' => 'Manual-Temporary-2026',
            'password_confirmation' => 'Manual-Temporary-2026',
        ])->assertRedirect()->assertSessionHas('status');

        $operator->refresh();
        $this->assertNotSame($oldHash, $operator->password);
        $this->assertTrue(Hash::check('Manual-Temporary-2026', $operator->password));
        $this->assertTrue($operator->must_change_password);
        $this->assertTrue($operator->credentials_ready);
        $this->assertTrue($operator->initial_credentials_issued);
        $this->assertDatabaseHas('audit_events', [
            'event' => 'user.password_reset_manually',
            'subject_id' => $operator->id,
        ]);
        $auditPayload = json_encode(\App\Models\AuditEvent::query()->where('event', 'user.password_reset_manually')->value('after'));
        $this->assertStringNotContainsString('Manual-Temporary-2026', $auditPayload);
        Notification::assertNothingSent();

        $this->post(route('logout'))->assertRedirect(route('login'));
        $this->post(route('login'), [
            'email' => $operator->email,
            'password' => 'Manual-Temporary-2026',
        ])->assertRedirect(route('dashboard'))
            ->assertSessionHas('password_reminder', true);
        $this->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Kata sandi awal atau sementara masih digunakan');
        $this->post(route('password.change.update'), [
            'current_password' => 'Manual-Temporary-2026',
            'password' => 'Operator-New-Password-2026',
            'password_confirmation' => 'Operator-New-Password-2026',
        ])->assertRedirect(route('dashboard'));
        $this->assertTrue(Hash::check('Operator-New-Password-2026', $operator->fresh()->password));
    }

    public function test_admin_cannot_manually_reset_its_current_account_from_user_management(): void
    {
        $admin = User::create([
            'name' => 'Admin',
            'email' => 'admin@example.test',
            'password' => 'Admin-Password-2026',
            'role' => 'admin',
            'is_active' => true,
        ]);

        $this->actingAs($admin)
            ->post(route('admin.users.reset-password', $admin), [
                'password' => 'Manual-Temporary-2026',
                'password_confirmation' => 'Manual-Temporary-2026',
            ])
            ->assertStatus(422);
        $this->assertTrue(Hash::check('Admin-Password-2026', $admin->fresh()->password));
    }

    public function test_admin_reset_artisan_command_resets_existing_account_and_requires_password_change(): void
    {
        $admin = User::create([
            'name' => 'Administrator Kemenko',
            'email' => 'admin@kemenko.go.id',
            'password' => 'Old-Admin-Password-2026',
            'role' => 'admin',
            'is_active' => true,
        ]);

        $this->artisan('renaksi:reset-admin-password', ['email' => $admin->email])
            ->expectsQuestion('Password baru administrator (minimal 12 karakter)', 'NewAdminPassword123')
            ->expectsQuestion('Ulangi password baru', 'NewAdminPassword123')
            ->assertExitCode(0);

        $admin->refresh();
        $this->assertSame('admin@kemenko.go.id', $admin->email);
        $this->assertSame('admin', $admin->role);
        $this->assertTrue($admin->must_change_password);
        $this->assertTrue(Hash::check('NewAdminPassword123', $admin->password));
        $this->assertDatabaseHas('audit_events', [
            'event' => 'user.admin_password_reset',
            'subject_id' => $admin->id,
        ]);
        $this->assertStringNotContainsString('NewAdminPassword123', json_encode(
            \App\Models\AuditEvent::query()->where('event', 'user.admin_password_reset')->value('after')
        ));
    }

    public function test_operator_login_collision_is_detected_before_any_account_is_changed(): void
    {
        $firstInstitution = Institution::create(['name' => 'Kementerian Perhubungan']);
        $secondInstitution = Institution::create(['name' => 'Badan Nasional Penanggulangan Bencana']);
        $firstOutput = $this->makeOutput('Keluaran Kemenhub');
        $secondOutput = $this->makeOutput('Keluaran BNPB');
        $firstOutput->institutions()->attach($firstInstitution->id, ['role' => 'responsible']);
        $secondOutput->institutions()->attach($secondInstitution->id, ['role' => 'responsible']);
        $firstOperator = User::create([
            'name' => 'Operator Kemenhub',
            'email' => 'old-kemenhub@example.test',
            'password' => 'old-password',
            'role' => 'operator',
            'institution_id' => $firstInstitution->id,
            'is_active' => true,
            'initial_credentials_issued' => true,
        ]);
        User::create([
            'name' => 'Akun yang bentrok',
            'email' => 'operator@bnpb.go.id',
            'password' => 'old-password',
            'role' => 'admin',
            'is_active' => true,
        ]);

        try {
            app(ResponsibleInstitutionAccountProvisioner::class)->sync();
            $this->fail('Sinkronisasi seharusnya menolak login ID duplikat.');
        } catch (\RuntimeException $exception) {
            $this->assertStringContainsString('tidak ada akun yang diubah', $exception->getMessage());
        }

        $this->assertSame('old-kemenhub@example.test', $firstOperator->fresh()->email);
        $this->assertDatabaseMissing('users', [
            'institution_id' => $secondInstitution->id,
            'role' => 'operator',
        ]);
    }

    public function test_sync_does_not_deactivate_duplicate_operator_accounts(): void
    {
        $institution = Institution::create(['name' => 'Kementerian Perhubungan']);
        $output = $this->makeOutput('Keluaran operator ganda');
        $output->institutions()->attach($institution->id, ['role' => 'responsible']);
        $first = User::create([
            'name' => 'Operator pertama',
            'email' => 'first-operator@example.test',
            'password' => 'First-Operator-2026',
            'role' => 'operator',
            'institution_id' => $institution->id,
            'is_active' => true,
            'initial_credentials_issued' => true,
        ]);
        $second = User::create([
            'name' => 'Operator kedua',
            'email' => 'second-operator@example.test',
            'password' => 'Second-Operator-2026',
            'role' => 'operator',
            'institution_id' => $institution->id,
            'is_active' => true,
            'initial_credentials_issued' => true,
        ]);
        $passwordHashes = [$first->password, $second->password];

        try {
            app(ResponsibleInstitutionAccountProvisioner::class)->sync();
            $this->fail('Sinkronisasi seharusnya menolak akun ganda tanpa menonaktifkannya.');
        } catch (\RuntimeException $exception) {
            $this->assertStringContainsString('tidak ada akun yang diubah', $exception->getMessage());
        }

        $this->assertTrue($first->fresh()->is_active);
        $this->assertTrue($second->fresh()->is_active);
        $this->assertSame('first-operator@example.test', $first->fresh()->email);
        $this->assertSame('second-operator@example.test', $second->fresh()->email);
        $this->assertSame($passwordHashes, [$first->fresh()->password, $second->fresh()->password]);
    }

    public function test_sync_preserves_an_existing_operator_deactivation(): void
    {
        $institution = Institution::create(['name' => 'Kementerian Perhubungan']);
        $output = $this->makeOutput('Keluaran operator nonaktif');
        $output->institutions()->attach($institution->id, ['role' => 'responsible']);
        $operator = User::create([
            'name' => 'Operator nonaktif',
            'email' => 'legacy-operator@example.test',
            'password' => 'Existing-Password-2026',
            'role' => 'operator',
            'institution_id' => $institution->id,
            'is_active' => false,
            'initial_credentials_issued' => true,
        ]);
        $passwordHash = $operator->password;

        app(ResponsibleInstitutionAccountProvisioner::class)->sync();

        $operator->refresh();
        $this->assertSame('operator@kemenhub.go.id', $operator->email);
        $this->assertFalse($operator->is_active);
        $this->assertSame($passwordHash, $operator->password);
    }

    private function makeOutput(string $name = 'Keluaran Akun Uji'): Output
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
}
