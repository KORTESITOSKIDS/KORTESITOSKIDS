<?php

namespace Tests\Feature\Console;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ActivateUserTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_reactivated_account_can_log_in_again(): void
    {
        $user = User::factory()->create(['email' => 'laura@example.com', 'active' => false]);

        $this->artisan('app:activate-user', ['email' => 'Laura@example.com'])
            ->expectsOutputToContain('Cuenta activada: ya puede iniciar sesión.')
            ->assertSuccessful();

        $this->assertTrue($user->fresh()->active);

        $this->fromFrontend();
        $this->postJson('/api/auth/session', ['email' => 'laura@example.com', 'password' => 'password'])
            ->assertOk();
    }

    public function test_an_account_that_is_already_active_is_left_as_is(): void
    {
        User::factory()->create(['email' => 'laura@example.com']);

        $this->artisan('app:activate-user', ['email' => 'laura@example.com'])
            ->expectsOutputToContain('La cuenta ya estaba activa.')
            ->assertSuccessful();
    }

    public function test_an_unknown_email_fails(): void
    {
        $this->artisan('app:activate-user', ['email' => 'nadie@example.com'])
            ->expectsOutputToContain('No existe una cuenta con ese correo.')
            ->assertFailed();
    }
}
