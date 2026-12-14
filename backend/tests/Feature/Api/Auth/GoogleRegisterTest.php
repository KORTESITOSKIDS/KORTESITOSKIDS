<?php

namespace Tests\Feature\Api\Auth;

use App\Actions\Auth\StartGoogleRegistration;
use App\Enums\Role;
use App\Integrations\Google\GoogleIdentity;
use App\Integrations\Google\GoogleIdTokenVerifier;
use App\Models\Country;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class GoogleRegisterTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->fromFrontend();
        $this->mock(GoogleIdTokenVerifier::class)
            ->shouldReceive('verify')
            ->andReturn(new GoogleIdentity('google-ana', 'ana@gmail.com', 'Ana Pérez', null));
    }

    private function start()
    {
        return $this->postJson('/api/auth/google/registration', ['credential' => 'google-token']);
    }

    private function details(array $overrides = []): array
    {
        return [
            'name' => 'Ana María Pérez',
            'phone_country_id' => Country::query()->where('iso_code', 'CO')->value('id'),
            'phone' => '300 123 4567',
            'terms' => true,
            ...$overrides,
        ];
    }

    public function test_new_person_starts_the_registration_without_an_account(): void
    {
        $this->start()
            ->assertOk()
            ->assertJsonPath('data.registration.email', 'ana@gmail.com')
            ->assertJsonPath('data.registration.name', 'Ana Pérez');

        $this->assertDatabaseCount('users', 0);
        $this->assertGuest();
    }

    public function test_registered_account_is_sent_to_log_in(): void
    {
        User::factory()->create(['email' => 'ana@gmail.com']);

        $this->start()
            ->assertConflict()
            ->assertJsonPath('code', 409)
            ->assertJsonPath('message', 'Ya tienes una cuenta con este correo.');

        $this->assertGuest();
    }

    public function test_linked_google_account_is_sent_to_log_in(): void
    {
        User::factory()->create(['email' => 'otro@gmail.com', 'google_id' => 'google-ana']);

        $this->start()->assertConflict();
    }

    public function test_staff_email_cannot_become_a_client(): void
    {
        User::factory()->worker()->unverified()->create(['email' => 'ana@gmail.com']);

        $this->start()->assertConflict();
    }

    public function test_person_completes_the_registration_and_is_logged_in(): void
    {
        $this->start()->assertOk();

        $this->postJson('/api/auth/google/account', $this->details())
            ->assertCreated()
            ->assertJsonPath('code', 201)
            ->assertJsonPath('message', 'Cuenta creada. Sesión iniciada.')
            ->assertJsonPath('data.email', 'ana@gmail.com')
            ->assertJsonPath('data.name', 'Ana María Pérez')
            ->assertJsonPath('data.phone.number', '3001234567');

        $user = User::query()->sole();
        $this->assertSame('google-ana', $user->google_id);
        $this->assertSame(Role::Client, $user->role);
        $this->assertNull($user->password);
        $this->assertNotNull($user->email_verified_at);
        $this->assertNotNull($user->terms_accepted_at);
        $this->assertAuthenticatedAs($user);
        $this->assertNull(session(StartGoogleRegistration::SESSION_KEY));
    }

    public function test_unverified_account_is_reused_without_its_old_password(): void
    {
        $old = User::factory()->unverified()->create(['email' => 'ana@gmail.com']);

        $this->start()->assertOk();
        $this->postJson('/api/auth/google/account', $this->details())->assertCreated();

        $user = User::query()->sole();
        $this->assertSame($old->id, $user->id);
        $this->assertNull($user->password);
        $this->assertSame('google-ana', $user->google_id);
    }

    public function test_account_cannot_be_created_without_starting_with_google(): void
    {
        $this->postJson('/api/auth/google/account', $this->details())
            ->assertNotFound()
            ->assertJsonPath('message', 'Tu registro con Google venció. Toca «Continuar con Google» otra vez.');

        $this->assertDatabaseCount('users', 0);
    }

    public function test_the_google_identity_expires_after_thirty_minutes(): void
    {
        $this->start()->assertOk();
        $this->travel(31)->minutes();

        $this->postJson('/api/auth/google/account', $this->details())->assertNotFound();

        $this->assertDatabaseCount('users', 0);
    }

    public function test_details_are_validated_in_spanish(): void
    {
        $this->start()->assertOk();

        $this->postJson('/api/auth/google/account', $this->details(['name' => ' ', 'phone' => '', 'terms' => false]))
            ->assertUnprocessable()
            ->assertJsonPath('errors.name.0', 'Escribe el nombre.')
            ->assertJsonPath('errors.terms.0', 'Debes aceptar la autorización de tratamiento de datos.')
            ->assertJsonValidationErrors(['phone']);

        $this->assertDatabaseCount('users', 0);
    }

    public function test_email_registered_meanwhile_is_not_duplicated(): void
    {
        $this->start()->assertOk();
        User::factory()->create(['email' => 'ana@gmail.com']);

        $this->postJson('/api/auth/google/account', $this->details())
            ->assertConflict()
            ->assertJsonPath('message', 'Ya tienes una cuenta con este correo.');

        $this->assertDatabaseCount('users', 1);
        $this->assertGuest();
    }

    public function test_google_profile_picture_is_saved_on_registration(): void
    {
        $picture = 'https://lh3.googleusercontent.com/a/avatar-new';
        $this->mock(GoogleIdTokenVerifier::class)
            ->shouldReceive('verify')
            ->andReturn(new GoogleIdentity('google-ana', 'ana@gmail.com', 'Ana Pérez', null, $picture));

        $this->start()->assertOk();
        $this->postJson('/api/auth/google/account', $this->details())
            ->assertCreated()
            ->assertJsonPath('data.avatar', $picture);

        $this->assertSame($picture, User::query()->sole()->avatar);
    }
}
