<?php

namespace Tests\Feature\Console;

use App\Models\Country;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\PendingCommand;
use Tests\TestCase;

class CreateUserTest extends TestCase
{
    use RefreshDatabase;

    public function test_creates_an_admin_who_can_log_in(): void
    {
        $this->createUser(email: ' LAURA@example.com ')
            ->expectsOutputToContain('Cuenta creada: Laura Gómez (laura@example.com) con el rol administrador.')
            ->assertSuccessful();

        $user = User::query()->where('email', 'laura@example.com')->firstOrFail();
        $this->assertSame('admin', $user->role->value);
        $this->assertTrue($user->active);
        $this->assertNotNull($user->email_verified_at);
        $this->assertSame('3001234567', $user->phone);
        $this->assertSame($this->countryId('CO'), $user->phone_country_id);

        $this->fromFrontend();
        $this->postJson('/api/auth/session', ['email' => 'laura@example.com', 'password' => 'secreto123'])
            ->assertOk()
            ->assertJsonPath('data.role', 'admin');
        $this->getJson('/api/auth/session')->assertOk();
    }

    public function test_creates_an_admin_with_a_whatsapp_from_another_country(): void
    {
        $this->createUser(country: $this->countryId('EC'), phone: '99-123-4567')
            ->expectsOutputToContain('con el rol administrador.')
            ->assertSuccessful();

        $user = User::query()->where('email', 'laura@example.com')->firstOrFail();
        $this->assertSame('admin', $user->role->value);
        $this->assertSame('991234567', $user->phone);
        $this->assertSame($this->countryId('EC'), $user->phone_country_id);
    }

    public function test_an_email_that_already_has_an_account_is_rejected(): void
    {
        User::factory()->create(['email' => 'laura@example.com']);

        $this->artisan('app:create-user')
            ->expectsQuestion('Nombre', 'Laura Gómez')
            ->expectsQuestion('Correo', 'Laura@example.com')
            ->expectsOutputToContain('Ya existe una cuenta con ese correo.')
            ->assertFailed();

        $this->assertDatabaseCount('users', 1);
    }

    public function test_an_invalid_email_is_rejected(): void
    {
        $this->artisan('app:create-user')
            ->expectsQuestion('Nombre', 'Laura Gómez')
            ->expectsQuestion('Correo', 'laura@')
            ->expectsOutputToContain('Escribe un correo válido.')
            ->assertFailed();
    }

    public function test_a_country_outside_the_list_is_rejected(): void
    {
        $this->artisan('app:create-user')
            ->expectsQuestion('Nombre', 'Laura Gómez')
            ->expectsQuestion('Correo', 'laura@example.com')
            ->expectsQuestion('País del WhatsApp', '999')
            ->expectsOutputToContain('Elige un país de la lista.')
            ->assertFailed();
    }

    public function test_a_whatsapp_with_the_wrong_number_of_digits_is_rejected(): void
    {
        $this->artisan('app:create-user')
            ->expectsQuestion('Nombre', 'Laura Gómez')
            ->expectsQuestion('Correo', 'laura@example.com')
            ->expectsQuestion('País del WhatsApp', (string) $this->countryId('CO'))
            ->expectsQuestion('Número de WhatsApp', '300123')
            ->expectsOutputToContain('El número de Colombia tiene 10 dígitos.')
            ->assertFailed();
    }

    public function test_a_short_password_is_rejected(): void
    {
        $this->createUser(password: 'corta', confirmation: null)
            ->expectsOutputToContain('La contraseña debe tener al menos 8 caracteres.')
            ->assertFailed();

        $this->assertDatabaseCount('users', 0);
    }

    public function test_a_password_longer_than_64_characters_is_rejected(): void
    {
        $this->createUser(password: str_repeat('a', 65), confirmation: null)
            ->expectsOutputToContain('La contraseña no puede tener más de 64 caracteres.')
            ->assertFailed();

        $this->assertDatabaseCount('users', 0);
    }

    public function test_passwords_that_do_not_match_are_rejected(): void
    {
        $this->createUser(confirmation: 'otra-clave')
            ->expectsOutputToContain('Las contraseñas no coinciden.')
            ->assertFailed();

        $this->assertDatabaseCount('users', 0);
    }

    private function createUser(
        string $email = 'laura@example.com',
        ?int $country = null,
        string $phone = '300 123 4567',
        string $password = 'secreto123',
        ?string $confirmation = 'secreto123',
    ): PendingCommand {
        $command = $this->artisan('app:create-user')
            ->expectsQuestion('Nombre', 'Laura Gómez')
            ->expectsQuestion('Correo', $email)
            ->expectsQuestion('País del WhatsApp', (string) ($country ?? $this->countryId('CO')))
            ->expectsQuestion('Número de WhatsApp', $phone)
            ->expectsQuestion('Contraseña', $password);

        return $confirmation === null ? $command : $command->expectsQuestion('Repite la contraseña', $confirmation);
    }

    private function countryId(string $isoCode): int
    {
        return Country::query()->where('iso_code', $isoCode)->value('id');
    }
}
