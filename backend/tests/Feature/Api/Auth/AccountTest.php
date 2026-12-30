<?php

namespace Tests\Feature\Api\Auth;

use App\Models\Country;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AccountTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->fromFrontend();
    }

    private function countryId(string $isoCode): int
    {
        return Country::query()->where('iso_code', $isoCode)->value('id');
    }

    private function validData(array $overrides = []): array
    {
        return [
            'name' => 'Ana Gómez',
            'phone_country_id' => $this->countryId('CO'),
            'phone' => '300 123 4567',
            ...$overrides,
        ];
    }

    public function test_client_updates_name_and_whatsapp(): void
    {
        $user = User::factory()->create(['email' => 'ana@example.com']);

        $this->actingAs($user)
            ->putJson('/api/auth/account', $this->validData(['phone_country_id' => $this->countryId('EC'), 'phone' => '98 765 4321']))
            ->assertOk()
            ->assertJsonPath('message', 'Guardamos tus datos.')
            ->assertJsonPath('data.name', 'Ana Gómez')
            ->assertJsonPath('data.email', 'ana@example.com')
            ->assertJsonPath('data.phone.iso_code', 'EC')
            ->assertJsonPath('data.phone.number', '987654321');

        $user->refresh();
        $this->assertSame('Ana Gómez', $user->name);
        $this->assertSame($this->countryId('EC'), $user->phone_country_id);
        $this->assertSame('987654321', $user->phone);
    }

    public function test_email_cannot_be_changed_from_the_account(): void
    {
        $user = User::factory()->create(['email' => 'ana@example.com']);

        $this->actingAs($user)
            ->putJson('/api/auth/account', $this->validData(['email' => 'otra@example.com']))
            ->assertOk()
            ->assertJsonPath('data.email', 'ana@example.com');

        $this->assertSame('ana@example.com', $user->fresh()->email);
    }

    public function test_invalid_data_is_rejected(): void
    {
        $user = User::factory()->create(['name' => 'Ana']);

        $this->actingAs($user)
            ->putJson('/api/auth/account', $this->validData(['name' => '', 'phone' => '300 123 456']))
            ->assertUnprocessable()
            ->assertJsonPath('message', 'Escribe el nombre.')
            ->assertJsonPath('errors.name.0', 'Escribe el nombre.')
            ->assertJsonPath('errors.phone.0', 'El número de Colombia tiene 10 dígitos.');

        $this->assertSame('Ana', $user->fresh()->name);
    }

    public function test_an_inactive_country_cannot_be_chosen(): void
    {
        Country::query()->where('iso_code', 'VE')->update(['active' => false]);

        $this->actingAs(User::factory()->create())
            ->putJson('/api/auth/account', $this->validData(['phone_country_id' => $this->countryId('VE')]))
            ->assertUnprocessable()
            ->assertJsonPath('errors.phone_country_id.0', 'Ese país no está disponible.');
    }

    public function test_the_team_updates_its_whatsapp_but_not_its_name(): void
    {
        foreach ([User::factory()->worker(), User::factory()->admin()] as $factory) {
            $member = $factory->create(['name' => 'Laura Gómez']);

            $this->actingAs($member)
                ->putJson('/api/auth/account', $this->validData(['name' => 'Otro nombre', 'phone' => '310 555 0000']))
                ->assertOk()
                ->assertJsonPath('message', 'Guardamos tus datos.')
                ->assertJsonPath('data.name', 'Laura Gómez')
                ->assertJsonPath('data.phone.number', '3105550000');

            $this->assertSame('Laura Gómez', $member->fresh()->name);
        }
    }

    public function test_only_signed_in_active_accounts_update_the_account(): void
    {
        $this->putJson('/api/auth/account', $this->validData())->assertUnauthorized();

        $this->actingAs(User::factory()->worker()->create(['active' => false]))
            ->putJson('/api/auth/account', $this->validData())
            ->assertForbidden()
            ->assertJsonPath('message', 'Tu cuenta está desactivada.');
    }

    public function test_session_tells_if_the_account_has_a_password(): void
    {
        $this->actingAs(User::factory()->create())
            ->getJson('/api/auth/session')
            ->assertJsonPath('data.has_password', true);

        $this->actingAs(User::factory()->create(['password' => null]))
            ->getJson('/api/auth/session')
            ->assertJsonPath('data.has_password', false);
    }
}
