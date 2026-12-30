<?php

namespace Tests\Feature\Api\Auth;

use App\Enums\Role;
use App\Mail\Auth\VerificationCode\VerificationCodeMail;
use App\Models\Country;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Mail\MailManager;
use Illuminate\Support\Facades\Exceptions;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Symfony\Component\Mailer\Exception\TransportException;
use Tests\TestCase;

class RegisterTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->fromFrontend();
        Mail::fake();
    }

    private function countryId(string $isoCode): int
    {
        return Country::query()->where('iso_code', $isoCode)->value('id');
    }

    private function validData(array $overrides = []): array
    {
        return [
            'name' => 'Ana Pérez',
            'email' => 'ana@example.com',
            'phone_country_id' => $this->countryId('CO'),
            'phone' => '300 123 4567',
            'password' => 'secret-password',
            'password_confirmation' => 'secret-password',
            'terms' => true,
            ...$overrides,
        ];
    }

    private function otherPerson(): array
    {
        return $this->validData([
            'name' => 'Otra persona',
            'phone' => '300 999 8877',
            'password' => 'other-password',
            'password_confirmation' => 'other-password',
        ]);
    }

    // Each person uses their own browser: keeps the current session and opens another one.
    private function switchBrowser(array $session = []): array
    {
        $current = $this->app['session']->all();
        $this->flushSession();
        $this->withSession($session);

        return $current;
    }

    private function latestCode(): string
    {
        $code = null;
        Mail::assertSent(VerificationCodeMail::class, function (VerificationCodeMail $mail) use (&$code) {
            $code = $mail->code;

            return true;
        });

        return $code;
    }

    private function verify(string $code)
    {
        return $this->postJson('/api/auth/verification', ['code' => $code]);
    }

    public function test_client_registers_and_receives_a_code_without_a_session(): void
    {
        $this->postJson('/api/auth/account', $this->validData())
            ->assertCreated()
            ->assertJsonPath('success', true)
            ->assertJsonPath('code', 201)
            ->assertJsonPath('message', 'Cuenta creada. Te enviamos un código a tu correo.')
            ->assertJsonPath('data.verification.email', 'ana@example.com')
            ->assertJsonPath('data.verification.resend_in', 300);

        $user = User::query()->sole();
        $this->assertSame($this->countryId('CO'), $user->phone_country_id);
        $this->assertSame('3001234567', $user->phone);
        $this->assertSame(Role::Client, $user->role);
        $this->assertNotNull($user->terms_accepted_at);
        $this->assertNull($user->email_verified_at);
        $this->assertGuest();
        Mail::assertSent(VerificationCodeMail::class, fn (VerificationCodeMail $mail) => $mail->hasTo('ana@example.com'));
    }

    public function test_registration_requires_accepting_the_data_authorization(): void
    {
        $this->postJson('/api/auth/account', $this->validData(['terms' => false]))
            ->assertUnprocessable()
            ->assertJsonPath('errors.terms.0', 'Debes aceptar la autorización de tratamiento de datos.');

        $this->assertDatabaseCount('users', 0);
    }

    public function test_registration_requires_the_whatsapp_country(): void
    {
        $this->postJson('/api/auth/account', $this->validData(['phone_country_id' => null]))
            ->assertUnprocessable()
            ->assertJsonPath('errors.phone_country_id.0', 'Elige el país del WhatsApp.');

        $this->assertDatabaseCount('users', 0);
    }

    public function test_an_inactive_country_cannot_be_chosen(): void
    {
        Country::query()->where('iso_code', 'VE')->update(['active' => false]);

        $this->postJson('/api/auth/account', $this->validData(['phone_country_id' => $this->countryId('VE')]))
            ->assertUnprocessable()
            ->assertJsonPath('errors.phone_country_id.0', 'Ese país no está disponible.');
    }

    public function test_the_number_must_have_the_digits_of_its_country(): void
    {
        $this->postJson('/api/auth/account', $this->validData(['phone' => '300 123 456']))
            ->assertUnprocessable()
            ->assertJsonPath('errors.phone.0', 'El número de Colombia tiene 10 dígitos.');

        $this->postJson('/api/auth/account', $this->validData(['phone_country_id' => $this->countryId('PE'), 'phone' => '1234567']))
            ->assertUnprocessable()
            ->assertJsonPath('errors.phone.0', 'El número de Perú tiene entre 8 y 9 dígitos.');

        $this->postJson('/api/auth/account', $this->validData(['phone' => '+57 300 123 4567']))
            ->assertUnprocessable()
            ->assertJsonPath('errors.phone.0', 'Escribe solo los números del WhatsApp.');

        $this->assertDatabaseCount('users', 0);
    }

    public function test_a_number_of_another_country_is_saved_with_its_country(): void
    {
        $this->postJson('/api/auth/account', $this->validData(['phone_country_id' => $this->countryId('EC'), 'phone' => '98 765 4321']))
            ->assertCreated();

        $user = User::query()->sole();
        $this->assertSame($this->countryId('EC'), $user->phone_country_id);
        $this->assertSame('987654321', $user->phone);
    }

    public function test_email_cannot_be_registered_twice(): void
    {
        User::factory()->create(['email' => 'ana@example.com']);

        $this->postJson('/api/auth/account', $this->validData(['email' => 'ANA@example.com']))
            ->assertUnprocessable()
            ->assertJsonPath('message', 'El correo ya está registrado.')
            ->assertJsonPath('errors.email.0', 'El correo ya está registrado.');
    }

    public function test_a_later_registration_of_the_same_email_does_not_change_the_account(): void
    {
        $this->postJson('/api/auth/account', $this->validData())->assertCreated();
        $owner = $this->switchBrowser();

        $this->postJson('/api/auth/account', $this->otherPerson())
            ->assertCreated()
            ->assertJsonPath('data.verification.email', 'ana@example.com');

        $user = User::query()->sole();
        $this->assertSame('Ana Pérez', $user->name);
        $this->assertTrue(Hash::check('secret-password', $user->password));

        $this->switchBrowser($owner);
        $this->verify($this->latestCode())->assertOk()->assertJsonPath('data.name', 'Ana Pérez');

        $user->refresh();
        $this->assertSame('3001234567', $user->phone);
        $this->assertTrue(Hash::check('secret-password', $user->password));
        $this->assertNotNull($user->email_verified_at);
        Mail::assertSent(VerificationCodeMail::class, 1);
    }

    public function test_the_owner_takes_back_an_account_someone_else_registered_first(): void
    {
        $this->postJson('/api/auth/account', $this->otherPerson())->assertCreated();
        $this->switchBrowser();
        $this->travel(3)->days();

        $this->postJson('/api/auth/account', $this->validData())->assertCreated();
        $this->assertSame('Otra persona', User::query()->sole()->name);

        $this->verify($this->latestCode())->assertOk()->assertJsonPath('data.name', 'Ana Pérez');

        $user = User::query()->sole();
        $this->assertSame('3001234567', $user->phone);
        $this->assertTrue(Hash::check('secret-password', $user->password));
        $this->assertFalse(Hash::check('other-password', $user->password));
        $this->assertTrue($user->terms_accepted_at->isToday());
    }

    public function test_the_last_registration_of_the_same_browser_counts(): void
    {
        User::factory()->unverified()->create(['email' => 'ana@example.com', 'name' => 'Otra persona']);

        $this->postJson('/api/auth/account', $this->validData(['phone' => '311 222 3344']))->assertCreated();
        $this->postJson('/api/auth/account', $this->validData())->assertCreated();

        $this->verify($this->latestCode())->assertOk();
        $this->assertSame('3001234567', User::query()->sole()->phone);
    }

    public function test_the_data_waits_for_a_new_code_when_the_first_one_expires(): void
    {
        User::factory()->unverified()->create(['email' => 'ana@example.com', 'name' => 'Otra persona']);

        $this->postJson('/api/auth/account', $this->validData())->assertCreated();
        $this->travel(16)->minutes();
        $this->verify($this->latestCode())->assertUnprocessable();

        $this->postJson('/api/auth/verification/code')->assertOk();
        $this->verify($this->latestCode())->assertOk();

        $this->assertSame('Ana Pérez', User::query()->sole()->name);
    }

    public function test_the_other_person_logging_in_only_reaches_the_code_screen(): void
    {
        $this->postJson('/api/auth/account', $this->otherPerson())->assertCreated();
        $this->switchBrowser();
        $this->travel(10)->minutes();
        $this->postJson('/api/auth/account', $this->validData())->assertCreated();
        $owner = $this->switchBrowser();

        $this->postJson('/api/auth/session', ['email' => 'ana@example.com', 'password' => 'other-password'])
            ->assertOk()
            ->assertJsonPath('data.verification.email', 'ana@example.com');
        $this->assertGuest();
        $other = $this->switchBrowser($owner);

        $this->verify($this->latestCode())->assertOk();

        $this->switchBrowser($other);
        $this->app['auth']->forgetGuards();
        $this->getJson('/api/auth/verification')->assertNotFound();
        $this->postJson('/api/auth/session', ['email' => 'ana@example.com', 'password' => 'other-password'])
            ->assertUnprocessable();
    }

    public function test_a_valid_login_on_the_same_device_drops_the_data_of_an_earlier_registration(): void
    {
        $this->postJson('/api/auth/account', $this->validData())->assertCreated();
        $this->switchBrowser();
        $this->travel(1)->days();

        $this->postJson('/api/auth/account', $this->otherPerson())->assertCreated();
        $this->travel(30)->minutes();
        $this->postJson('/api/auth/session', ['email' => 'ana@example.com', 'password' => 'secret-password'])
            ->assertOk()
            ->assertJsonPath('data.verification.email', 'ana@example.com');

        $this->verify($this->latestCode())->assertOk()->assertJsonPath('data.name', 'Ana Pérez');

        $user = User::query()->sole();
        $this->assertSame('3001234567', $user->phone);
        $this->assertTrue(Hash::check('secret-password', $user->password));
        $this->assertFalse(Hash::check('other-password', $user->password));
    }

    public function test_a_failed_login_keeps_the_data_of_the_registration(): void
    {
        $this->postJson('/api/auth/account', $this->otherPerson())->assertCreated();
        $this->switchBrowser();
        $this->travel(3)->days();

        $this->postJson('/api/auth/account', $this->validData())->assertCreated();
        $this->postJson('/api/auth/session', ['email' => 'ana@example.com', 'password' => 'wrong-password'])
            ->assertUnprocessable();

        $this->verify($this->latestCode())->assertOk()->assertJsonPath('data.name', 'Ana Pérez');
        $this->assertTrue(Hash::check('secret-password', User::query()->sole()->password));
    }

    public function test_an_unverified_staff_account_cannot_be_taken_over(): void
    {
        User::factory()->admin()->unverified()->create(['email' => 'ana@example.com']);

        $this->postJson('/api/auth/account', $this->validData())
            ->assertUnprocessable()
            ->assertJsonPath('errors.email.0', 'El correo ya está registrado.');

        Mail::assertNothingSent();
    }

    public function test_nothing_is_saved_when_the_email_cannot_be_sent(): void
    {
        Exceptions::fake();
        Mail::swap(new MailManager($this->app));
        config([
            'mail.default' => 'unreachable',
            'mail.mailers.unreachable' => ['transport' => 'smtp', 'host' => '127.0.0.1', 'port' => 1, 'timeout' => 1],
        ]);

        $this->postJson('/api/auth/account', $this->validData())
            ->assertStatus(500)
            ->assertJsonPath('message', 'No pudimos enviar el código. Inténtalo de nuevo en unos minutos.');

        $this->assertDatabaseCount('users', 0);
        $this->assertDatabaseCount('email_verification_codes', 0);
        $this->assertGuest();
        Exceptions::assertReported(TransportException::class);
    }

    public function test_one_connection_can_register_twenty_accounts_a_day(): void
    {
        foreach (range(1, 20) as $i) {
            if ($i % 5 === 1) {
                $this->travel(1)->minutes();
            }
            $this->postJson('/api/auth/account', $this->validData(['email' => "ana{$i}@example.com"]))->assertCreated();
            $this->app['session']->flush();
        }

        $this->travel(1)->minutes();
        $this->postJson('/api/auth/account', $this->validData(['email' => 'ana21@example.com']))
            ->assertStatus(429)
            ->assertJsonPath('message', 'Hiciste demasiados registros hoy. Inténtalo mañana.');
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
