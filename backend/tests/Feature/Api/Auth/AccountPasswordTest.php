<?php

namespace Tests\Feature\Api\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AccountPasswordTest extends TestCase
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
            'current_password' => 'password',
            'password' => 'nueva-clave',
            'password_confirmation' => 'nueva-clave',
            ...$overrides,
        ];
    }

    public function test_client_changes_the_password_and_keeps_the_session(): void
    {
        $user = User::factory()->create(['remember_token' => 'token-viejo']);

        $this->actingAs($user)
            ->putJson('/api/auth/account/password', $this->validData())
            ->assertOk()
            ->assertJsonPath('message', 'Cambiamos tu contraseña.')
            ->assertJsonPath('data.has_password', true);

        $user->refresh();
        $this->assertTrue(Hash::check('nueva-clave', $user->password));
        $this->assertNotSame('token-viejo', $user->remember_token);

        $this->getJson('/api/auth/session')->assertOk();
    }

    public function test_other_sessions_are_closed_after_the_change(): void
    {
        $user = User::factory()->create();
        $oldHash = Auth::guard('web')->hashPasswordForCookie($user->password);

        $this->actingAs($user)->putJson('/api/auth/account/password', $this->validData())->assertOk();

        $this->withSession(['password_hash_web' => $oldHash])
            ->actingAs($user->fresh())
            ->getJson('/api/auth/session')
            ->assertUnauthorized();
    }

    public function test_the_current_password_must_be_right(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->putJson('/api/auth/account/password', $this->validData(['current_password' => 'otra-clave']))
            ->assertUnprocessable()
            ->assertJsonPath('message', 'La contraseña actual no es correcta.')
            ->assertJsonPath('errors.current_password.0', 'La contraseña actual no es correcta.');

        $this->actingAs($user)
            ->putJson('/api/auth/account/password', $this->validData(['current_password' => '']))
            ->assertUnprocessable()
            ->assertJsonPath('errors.current_password.0', 'Escribe tu contraseña actual.');

        $this->assertTrue(Hash::check('password', $user->fresh()->password));
    }

    public function test_the_new_password_is_validated(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->putJson('/api/auth/account/password', $this->validData(['password' => 'corta', 'password_confirmation' => 'corta']))
            ->assertUnprocessable()
            ->assertJsonPath('errors.password.0', 'La contraseña debe tener al menos 8 caracteres.');

        $long = str_repeat('a', 65);
        $this->actingAs($user)
            ->putJson('/api/auth/account/password', $this->validData(['password' => $long, 'password_confirmation' => $long]))
            ->assertUnprocessable()
            ->assertJsonPath('errors.password.0', 'La contraseña no puede tener más de 64 caracteres.');

        $this->actingAs($user)
            ->putJson('/api/auth/account/password', $this->validData(['password_confirmation' => 'otra-clave']))
            ->assertUnprocessable()
            ->assertJsonPath('errors.password.0', 'La confirmación de la contraseña no coincide.');
    }

    public function test_a_google_account_creates_its_first_password(): void
    {
        $user = User::factory()->create(['password' => null]);

        $this->actingAs($user)
            ->putJson('/api/auth/account/password', $this->validData(['current_password' => 'lo-que-sea']))
            ->assertOk()
            ->assertJsonPath('message', 'Creamos tu contraseña.')
            ->assertJsonPath('data.has_password', true);

        $this->assertTrue(Hash::check('nueva-clave', $user->fresh()->password));
    }

    public function test_a_worker_changes_the_password_too(): void
    {
        $this->assertTeamChangesThePassword(User::factory()->worker()->create());
    }

    public function test_an_admin_changes_the_password_too(): void
    {
        $this->assertTeamChangesThePassword(User::factory()->admin()->create());
    }

    public function test_a_guest_cannot_change_a_password(): void
    {
        $this->putJson('/api/auth/account/password', $this->validData())->assertUnauthorized();
    }

    private function assertTeamChangesThePassword(User $member): void
    {
        $this->actingAs($member)
            ->putJson('/api/auth/account/password', $this->validData())
            ->assertOk()
            ->assertJsonPath('message', 'Cambiamos tu contraseña.');

        $this->assertTrue(Hash::check('nueva-clave', $member->fresh()->password));
    }

    public function test_too_many_attempts_are_blocked(): void
    {
        $user = User::factory()->create();

        for ($i = 0; $i < 5; $i++) {
            $this->actingAs($user)
                ->putJson('/api/auth/account/password', $this->validData(['current_password' => 'otra-clave']))
                ->assertUnprocessable();
        }

        $this->actingAs($user)
            ->putJson('/api/auth/account/password', $this->validData())
            ->assertTooManyRequests();
    }
}
