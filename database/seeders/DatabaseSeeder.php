<?php

namespace Database\Seeders;

use App\Models\Institution;
use App\Models\User;
use App\Services\ReportingPeriodProvisioner;
use App\Services\ResponsibleInstitutionAccountProvisioner;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call(PerpresMasterSeeder::class);

        $email = env('RENASKI_ADMIN_EMAIL', app()->isProduction() ? null : 'admin@kemenko.go.id');
        $password = env('RENASKI_ADMIN_PASSWORD', app()->isProduction() ? null : 'password');

        $admin = null;
        if ($email && $password) {
            $admin = User::updateOrCreate(
                ['email' => $email],
                [
                    'name' => env('RENASKI_ADMIN_NAME', 'Administrator Kemenko'),
                    'password' => $password,
                    'role' => 'admin',
                    'institution_id' => Institution::firstOrCreate([
                        'name' => 'Kementerian Koordinator Bidang Perekonomian',
                    ])->id,
                    'is_active' => true,
                    'credentials_ready' => true,
                    'initial_credentials_issued' => true,
                    'must_change_password' => false,
                ],
            );
        }

        // Seed 12 open monthly reporting periods for each plan year (2026–2029) so K/L operators can report immediately.
        app(ReportingPeriodProvisioner::class)->ensurePlanYearsOpen($admin?->id);

        // Provision one active operator account for each of the 20 responsible K/L institutions.
        app(ResponsibleInstitutionAccountProvisioner::class)->sync($admin);

        $operatorStarterPassword = env('RENASKI_OPERATOR_PASSWORD', app()->isProduction() ? null : 'password');
        if ($operatorStarterPassword) {
            User::query()
                ->where('role', 'operator')
                ->where('initial_credentials_issued', false)
                ->get()
                ->each(function (User $operator) use ($operatorStarterPassword): void {
                    $operator->forceFill([
                        'password' => $operatorStarterPassword,
                        'admin_visible_password' => $operatorStarterPassword,
                        'credentials_ready' => true,
                        'initial_credentials_issued' => true,
                        'must_change_password' => true,
                    ])->save();
                });
        }
    }
}
