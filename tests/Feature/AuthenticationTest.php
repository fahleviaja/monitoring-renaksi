<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use RefreshDatabase;

    public function test_active_user_can_log_in(): void
    {
        $user = User::create([
            'name' => 'Operator',
            'email' => 'operator@example.test',
            'password' => 'long-enough-password',
            'role' => 'operator',
            'is_active' => true,
            'initial_credentials_issued' => true,
        ]);

        $this->post(route('login'), [
            'email' => $user->email,
            'password' => 'long-enough-password',
        ])->assertRedirect(route('dashboard'));

        $this->assertAuthenticatedAs($user);
    }

    public function test_inactive_user_cannot_log_in(): void
    {
        User::create([
            'name' => 'Disabled',
            'email' => 'disabled@example.test',
            'password' => 'long-enough-password',
            'role' => 'operator',
            'is_active' => false,
        ]);

        $this->post(route('login'), [
            'email' => 'disabled@example.test',
            'password' => 'long-enough-password',
        ])->assertSessionHasErrors('email');

        $this->assertGuest();
    }
}
