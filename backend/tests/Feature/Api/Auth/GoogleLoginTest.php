<?php

namespace Tests\Feature\Api\Auth;

use App\Actions\Workers\InviteStaff;
use App\Integrations\Google\GoogleIdentity;
use App\Integrations\Google\GoogleIdTokenVerifier;
use App\Models\User;
use App\Models\WorkerType;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class GoogleLoginTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->fromFrontend();
    }

    private function googleReturns(?GoogleIdentity $identity): void
    {
        $this->mock(GoogleIdTokenVerifier::class)->shouldReceive('verify')->andReturn($identity);
    }

    private function identity(string $email = 'ana@gmail.com', ?string $hostedDomain = null, string $id = 'google-ana'): GoogleIdentity
    {
        return new GoogleIdentity($id, $email, 'Ana Pérez', $hostedDomain);
    }

    private function signIn()
    {
        return $this->postJson('/api/auth/google/session', ['credential' => 'google-token']);
    }

    public function test_linked_account_logs_in(): void
    {
        $user = User::factory()->create(['email' => 'ana@gmail.com', 'google_id' => 'google-ana']);
        $this->googleReturns($this->identity());

        $this->signIn()
            ->assertOk()
            ->assertJsonPath('code', 200)
            ->assertJsonPath('message', 'Sesión iniciada.')
            ->assertJsonPath('data.email', 'ana@gmail.com')
            ->assertJsonMissingPath('data.google_id');

        $this->assertAuthenticatedAs($user);
    }

    public function test_gmail_account_with_password_is_linked_and_logs_in(): void
    {
        $user = User::factory()->create(['email' => 'ana@gmail.com']);
        $this->googleReturns($this->identity());

        $this->signIn()->assertOk();

        $this->assertSame('google-ana', $user->fresh()->google_id);
        $this->assertAuthenticatedAs($user);
    }

    public function test_workspace_account_is_linked(): void
    {
        $user = User::factory()->create(['email' => 'ana@empresa.com']);
        $this->googleReturns($this->identity('ana@empresa.com', 'empresa.com'));

        $this->signIn()->assertOk()->assertJsonPath('data.role', 'client');

        $this->assertAuthenticatedAs($user);
    }

    public function test_unregistered_person_cannot_log_in(): void
    {
        $this->googleReturns($this->identity());

        $this->signIn()
            ->assertNotFound()
            ->assertJsonPath('success', false)
            ->assertJsonPath('code', 404)
            ->assertJsonPath('message', 'Aún no estás registrado.');

        $this->assertDatabaseCount('users', 0);
        $this->assertGuest();
    }

    public function test_unverified_client_account_counts_as_not_registered(): void
    {
        $user = User::factory()->unverified()->create(['email' => 'ana@gmail.com']);
        $this->googleReturns($this->identity());

        $this->signIn()->assertNotFound()->assertJsonPath('message', 'Aún no estás registrado.');

        $this->assertNull($user->fresh()->google_id);
        $this->assertGuest();
    }

    public function test_other_providers_cannot_take_over_an_account_with_that_email(): void
    {
        $user = User::factory()->create(['email' => 'ana@hotmail.com']);
        $this->googleReturns($this->identity('ana@hotmail.com'));

        $this->signIn()
            ->assertConflict()
            ->assertJsonPath('message', 'Ya tienes una cuenta con este correo. Inicia sesión con tu contraseña.');

        $this->assertNull($user->fresh()->google_id);
        $this->assertGuest();
    }

    public function test_account_linked_to_another_google_account_is_not_replaced(): void
    {
        $user = User::factory()->create(['email' => 'ana@gmail.com', 'google_id' => 'google-other']);
        $this->googleReturns($this->identity());

        $this->signIn()->assertConflict()->assertJsonPath('message', 'Esta cuenta ya está vinculada a otra cuenta de Google.');

        $this->assertSame('google-other', $user->fresh()->google_id);
        $this->assertGuest();
    }

    public function test_deactivated_account_cannot_log_in(): void
    {
        User::factory()->create(['email' => 'ana@gmail.com', 'google_id' => 'google-ana', 'active' => false]);
        $this->googleReturns($this->identity());

        $this->signIn()->assertForbidden()->assertJsonPath('message', 'Tu cuenta está desactivada.');

        $this->assertGuest();
    }

    public function test_invalid_google_token_is_rejected(): void
    {
        $this->googleReturns(null);

        $this->signIn()
            ->assertUnprocessable()
            ->assertJsonPath('message', 'No pudimos verificar tu cuenta de Google. Intenta de nuevo.');

        $this->postJson('/api/auth/google/session')
            ->assertUnprocessable()
            ->assertJsonPath('errors.credential.0', 'No pudimos verificar tu cuenta de Google. Intenta de nuevo.');
    }

    public function test_eleventh_attempt_in_a_minute_is_blocked(): void
    {
        $this->googleReturns($this->identity());

        for ($attempt = 0; $attempt < 10; $attempt++) {
            $this->signIn()->assertNotFound();
        }

        $this->signIn()->assertTooManyRequests();
    }

    public function test_logged_in_user_cannot_log_in_again(): void
    {
        $this->actingAs(User::factory()->create());

        $this->signIn()->assertConflict()->assertJsonPath('message', 'Ya iniciaste sesión.');
    }

    public function test_google_profile_picture_is_saved_on_login(): void
    {
        $user = User::factory()->create(['email' => 'ana@gmail.com', 'google_id' => 'google-ana', 'avatar' => null]);
        $picture = 'https://lh3.googleusercontent.com/a/avatar-ana';
        $this->googleReturns(new GoogleIdentity('google-ana', 'ana@gmail.com', 'Ana Pérez', null, $picture));

        $this->signIn()
            ->assertOk()
            ->assertJsonPath('data.avatar', $picture);

        $this->assertSame($picture, $user->fresh()->avatar);
    }

    public function test_team_accounts_sign_in_with_email_and_password(): void
    {
        $laura = User::factory()->worker()->create(['email' => 'ana@gmail.com', 'google_id' => 'google-ana', 'avatar' => 'team/laura.webp']);
        $this->googleReturns(new GoogleIdentity('google-ana', 'ana@gmail.com', 'Ana Pérez', null, 'https://lh3.googleusercontent.com/a/ana'));

        $this->signIn()
            ->assertForbidden()
            ->assertJsonPath('message', 'Las cuentas del equipo entran con correo y contraseña.');

        $this->assertSame('team/laura.webp', $laura->fresh()->storedAvatarPath());
        $this->assertGuest();
    }

    public function test_an_admin_is_not_linked_to_google(): void
    {
        $admin = User::factory()->admin()->create(['email' => 'ana@gmail.com']);
        $this->googleReturns($this->identity());

        $this->signIn()
            ->assertForbidden()
            ->assertJsonPath('message', 'Las cuentas del equipo entran con correo y contraseña.');

        $this->assertNull($admin->fresh()->google_id);
        $this->assertGuest();
    }

    public function test_any_team_account_gets_the_same_answer(): void
    {
        User::factory()->worker()->create(['email' => 'ana@hotmail.com', 'active' => false]);
        $this->googleReturns($this->identity('ana@hotmail.com'));

        $this->signIn()
            ->assertForbidden()
            ->assertJsonPath('message', 'Las cuentas del equipo entran con correo y contraseña.');

        $this->assertGuest();
    }

    public function test_a_client_with_a_pending_invitation_still_signs_in_with_google(): void
    {
        Mail::fake();
        $client = User::factory()->create(['email' => 'ana@gmail.com', 'google_id' => 'google-ana']);
        app(InviteStaff::class)->handle([
            'name' => 'Ana Pérez',
            'email' => 'ana@gmail.com',
            'role' => 'worker',
            'worker_type_id' => WorkerType::query()->where('code', 'hairdresser')->value('id'),
        ], User::factory()->admin()->create());
        $this->googleReturns($this->identity());

        $this->signIn()->assertOk()->assertJsonPath('data.role', 'client');

        $this->assertAuthenticatedAs($client);
    }
}
