<?php

namespace Tests\Feature\Api\Auth;

use App\Enums\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RegisterTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->fromFrontend();
    }

    private function validData(array $overrides = []): array
    {
        return [
            'name' => 'Ana Pérez',
            'email' => 'ana@example.com',
            'phone' => '+57 300 123 4567',
            'password' => 'secret-password',
            'password_confirmation' => 'secret-password',
            'terms' => true,
            ...$overrides,
        ];
    }

    public function test_client_registers_and_is_logged_in(): void
    {
        $this->postJson('/api/auth/account', $this->validData())
            ->assertCreated()
            ->assertJsonPath('success', true)
            ->assertJsonPath('code', 201)
            ->assertJsonPath('message', 'Cuenta creada.')
            ->assertJsonPath('data.role', 'client')
            ->assertJsonPath('data.phone', '+573001234567');

        $user = User::query()->sole();
        $this->assertNotNull($user->terms_accepted_at);
        $this->assertAuthenticatedAs($user);
    }

    public function test_registration_requires_accepting_the_data_authorization(): void
    {
        $this->postJson('/api/auth/account', $this->validData(['terms' => false]))
            ->assertUnprocessable()
            ->assertJsonPath('errors.terms.0', 'Debes aceptar la autorización de tratamiento de datos.');

        $this->assertDatabaseCount('users', 0);
    }

    public function test_email_cannot_be_registered_twice(): void
    {
        User::factory()->create(['email' => 'ana@example.com']);

        $this->postJson('/api/auth/account', $this->validData(['email' => 'ANA@example.com']))
            ->assertUnprocessable()
            ->assertJsonPath('message', 'El correo ya está registrado.')
            ->assertJsonPath('errors.email.0', 'El correo ya está registrado.');
    }

    public function test_phone_needs_country_code(): void
    {
        $this->postJson('/api/auth/account', $this->validData(['phone' => '3001234567']))
            ->assertUnprocessable()
            ->assertJsonPath('errors.phone.0', 'Escribe el WhatsApp con indicativo, por ejemplo +573001234567.');
    }

    public function test_nobody_can_register_as_admin(): void
    {
        $this->postJson('/api/auth/account', $this->validData(['role' => 'admin', 'active' => false]))
            ->assertCreated();

        $user = User::query()->sole();
        $this->assertSame(Role::Client, $user->role);
        $this->assertTrue($user->active);
    }

    public function test_logged_in_user_cannot_register_again(): void
    {
        $this->actingAs(User::factory()->create())
            ->postJson('/api/auth/account', $this->validData())
            ->assertConflict()
            ->assertJsonPath('message', 'Ya iniciaste sesión.');

        $this->assertDatabaseCount('users', 1);
    }
}
