<?php

namespace Tests\Feature\Console;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DeactivateUserTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_deactivated_account_cannot_log_in_or_keep_using_the_app(): void
    {
        $user = User::factory()->create(['email' => 'laura@example.com']);

        $this->artisan('app:deactivate-user', ['email' => ' LAURA@example.com '])
            ->expectsConfirmation("¿Desactivar la cuenta de {$user->name} (laura@example.com)?", 'yes')
            ->expectsOutputToContain('Cuenta desactivada: ya no puede iniciar sesión.')
            ->assertSuccessful();

        $this->assertFalse($user->fresh()->active);

        $this->actingAs($user->fresh())
            ->getJson('/api/auth/session')
            ->assertForbidden()
            ->assertJsonPath('message', 'Tu cuenta está desactivada.');

        $this->app['auth']->forgetGuards();
        $this->fromFrontend();
        $this->postJson('/api/auth/session', ['email' => 'laura@example.com', 'password' => 'password'])
            ->assertUnprocessable();
        $this->assertGuest();
    }

    public function test_answering_no_changes_nothing(): void
    {
        $user = User::factory()->create(['email' => 'laura@example.com']);

        $this->artisan('app:deactivate-user', ['email' => 'laura@example.com'])
            ->expectsConfirmation("¿Desactivar la cuenta de {$user->name} (laura@example.com)?", 'no')
            ->expectsOutputToContain('No se cambió nada.')
            ->assertSuccessful();

        $this->assertTrue($user->fresh()->active);
    }

    public function test_an_account_that_is_already_deactivated_is_left_as_is(): void
    {
        User::factory()->create(['email' => 'laura@example.com', 'active' => false]);

        $this->artisan('app:deactivate-user', ['email' => 'laura@example.com'])
            ->expectsOutputToContain('La cuenta ya estaba desactivada.')
            ->assertSuccessful();
    }

    public function test_an_unknown_email_fails(): void
    {
        $this->artisan('app:deactivate-user', ['email' => 'nadie@example.com'])
            ->expectsOutputToContain('No existe una cuenta con ese correo.')
            ->assertFailed();
    }
}
