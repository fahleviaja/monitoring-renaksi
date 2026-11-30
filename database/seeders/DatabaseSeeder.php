<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Institution;
use App\Models\User;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call(PerpresMasterSeeder::class);

        $email = env('RENASKI_ADMIN_EMAIL', app()->isProduction() ? null : 'admin@kemenko.go.id');
        $password = env('RENASKI_ADMIN_PASSWORD', app()->isProduction() ? null : 'password');

        if ($email && $password) {
            User::updateOrCreate(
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
    }
}
