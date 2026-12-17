<?php

namespace Tests\Feature\Api\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LoginTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->fromFrontend();
    }

    public function test_user_logs_in_with_valid_credentials(): void
    {
        $user = User::factory()->create(['email' => 'ana@example.com']);

        $this->postJson('/api/auth/session', ['email' => ' ANA@example.com ', 'password' => 'password'])
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('code', 200)
            ->assertJsonPath('message', 'Sesión iniciada.')
            ->assertJsonPath('data.id', $user->id)
            ->assertJsonPath('data.role', 'client')
            ->assertJsonMissingPath('data.password')
            ->assertJsonMissingPath('data.google_id');

        $this->assertAuthenticatedAs($user);
    }

    public function test_wrong_credentials_are_rejected(): void
    {
        User::factory()->create(['email' => 'ana@example.com']);

        $this->postJson('/api/auth/session', ['email' => 'ana@example.com', 'password' => 'wrong-password'])
            ->assertUnprocessable()
            ->assertJsonPath('success', false)
            ->assertJsonPath('code', 422)
            ->assertJsonPath('message', 'Correo o contraseña incorrectos.')
            ->assertJsonPath('errors.email.0', 'Correo o contraseña incorrectos.');

        $this->assertGuest();
    }

    public function test_deactivated_account_cannot_log_in(): void
    {
        User::factory()->create(['email' => 'ana@example.com', 'active' => false]);

        $this->postJson('/api/auth/session', ['email' => 'ana@example.com', 'password' => 'password'])
            ->assertUnprocessable()
            ->assertJsonPath('message', 'Correo o contraseña incorrectos.');

        $this->assertGuest();
    }

    public function test_account_without_password_cannot_log_in_with_password(): void
    {
        User::factory()->create(['email' => 'ana@example.com', 'password' => null]);

        $this->postJson('/api/auth/session', ['email' => 'ana@example.com', 'password' => 'password'])
            ->assertUnprocessable();

        $this->assertGuest();
    }

    public function test_sixth_attempt_in_a_minute_is_blocked(): void
    {
        User::factory()->create(['email' => 'ana@example.com']);

        for ($attempt = 1; $attempt <= 5; $attempt++) {
            $this->postJson('/api/auth/session', ['email' => 'ana@example.com', 'password' => 'wrong-password'])
                ->assertUnprocessable();
        }

        $this->postJson('/api/auth/session', ['email' => 'ana@example.com', 'password' => 'password'])
            ->assertTooManyRequests()
            ->assertJsonPath('success', false)
            ->assertJsonPath('code', 429)
            ->assertJsonPath('message', 'Demasiados intentos. Espera un momento e inténtalo de nuevo.')
            ->assertHeader('Retry-After');
    }

    public function test_missing_fields_show_spanish_messages(): void
    {
        $this->postJson('/api/auth/session', [])
            ->assertUnprocessable()
            ->assertJsonPath('message', 'Escribe el correo.')
            ->assertJsonPath('errors.email.0', 'Escribe el correo.')
            ->assertJsonPath('errors.password.0', 'Escribe la contraseña.');
    }

    public function test_logged_in_user_cannot_log_in_again(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->postJson('/api/auth/session', ['email' => $user->email, 'password' => 'password'])
            ->assertConflict()
            ->assertJsonPath('code', 409)
            ->assertJsonPath('message', 'Ya iniciaste sesión.');
    }

    public function test_logged_in_user_gets_their_session(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->getJson('/api/auth/session')
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.email', $user->email);
    }

    public function test_guest_has_no_session(): void
    {
        $this->getJson('/api/auth/session')
            ->assertUnauthorized()
            ->assertJsonPath('success', false)
            ->assertJsonPath('code', 401)
            ->assertJsonPath('message', 'Inicia sesión para continuar.');
    }

    public function test_deactivated_user_loses_access_immediately(): void
    {
        $user = User::factory()->create(['active' => false]);

        $this->actingAs($user)->getJson('/api/auth/session')
            ->assertForbidden()
            ->assertJsonPath('code', 403)
            ->assertJsonPath('message', 'Tu cuenta está desactivada.');
    }

    public function test_user_logs_out(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->deleteJson('/api/auth/session')
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('message', 'Sesión cerrada.')
            ->assertJsonMissingPath('data');

        $this->assertGuest('web');
    }
}
