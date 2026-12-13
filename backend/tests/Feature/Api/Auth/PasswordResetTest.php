<?php

namespace Tests\Feature\Api\Auth;

use App\Mail\Auth\PasswordReset\PasswordResetMail;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class PasswordResetTest extends TestCase
{
    use RefreshDatabase;

    private const NEUTRAL = 'Si el correo tiene una cuenta, te enviamos un enlace para crear una contraseña nueva.';

    protected function setUp(): void
    {
        parent::setUp();
        $this->fromFrontend();
        Mail::fake();
        $this->travelTo(Carbon::parse('2026-12-10 15:00', 'America/Bogota'));
    }

    public function test_registered_account_gets_a_link_that_lasts_15_minutes(): void
    {
        User::factory()->create(['email' => 'ana@example.com']);

        $this->postJson('/api/auth/password-reset', ['email' => ' ANA@example.com '])
            ->assertOk()
            ->assertJsonPath('message', self::NEUTRAL)
            ->assertJsonPath('data.resend_in', 300)
            ->assertJsonPath('data.expires_in', 900);

        Mail::assertSent(PasswordResetMail::class, function (PasswordResetMail $mail) {
            parse_str((string) parse_url($mail->url, PHP_URL_QUERY), $query);

            return $mail->hasTo('ana@example.com')
                && str_starts_with($mail->url, config('app.frontend_url').'/reset-password?')
                && $query['email'] === 'ana@example.com'
                && strlen($query['token']) === 64;
        });
        $this->assertDatabaseCount('password_reset_tokens', 1);
    }

    public function test_unknown_unverified_or_deactivated_accounts_get_the_same_answer_and_no_email(): void
    {
        User::factory()->unverified()->create(['email' => 'unverified@example.com']);
        User::factory()->create(['email' => 'off@example.com', 'active' => false]);

        foreach (['nobody@example.com', 'unverified@example.com', 'off@example.com'] as $email) {
            $this->postJson('/api/auth/password-reset', ['email' => $email])
                ->assertOk()
                ->assertJsonPath('message', self::NEUTRAL)
                ->assertJsonPath('data.resend_in', 300);
        }

        Mail::assertNothingSent();
        $this->assertDatabaseCount('password_reset_tokens', 0);
    }

    public function test_three_links_a_day_waiting_5_and_then_30_minutes(): void
    {
        User::factory()->create(['email' => 'ana@example.com']);
        $ask = fn () => $this->postJson('/api/auth/password-reset', ['email' => 'ana@example.com']);

        $ask()->assertOk()->assertJsonPath('data.resend_in', 300);
        $ask()->assertTooManyRequests()->assertJsonPath('message', 'Espera 5 minutos para pedir otro enlace.');

        $this->travel(5)->minutes();
        $ask()->assertOk()->assertJsonPath('data.resend_in', 1800);

        $this->travel(29)->minutes();
        $ask()->assertTooManyRequests()->assertJsonPath('message', 'Espera 1 minuto para pedir otro enlace.');

        $this->travel(1)->minutes();
        $ask()->assertOk()->assertJsonPath('data.resend_in', null);

        $this->travel(2)->hours();
        $ask()->assertTooManyRequests()
            ->assertJsonPath('message', 'Ya pediste 3 enlaces hoy. Revisa tu correo o inténtalo mañana.');
        Mail::assertSent(PasswordResetMail::class, 3);

        $this->travelTo(Carbon::parse('2026-12-11 00:01', 'America/Bogota'));
        $ask()->assertOk()->assertJsonPath('data.resend_in', 300);
    }

    public function test_an_email_without_account_has_the_same_waits(): void
    {
        $this->postJson('/api/auth/password-reset', ['email' => 'nobody@example.com'])->assertOk();

        $this->postJson('/api/auth/password-reset', ['email' => 'nobody@example.com'])
            ->assertTooManyRequests()
            ->assertJsonPath('message', 'Espera 5 minutos para pedir otro enlace.');
    }

    public function test_the_whole_app_sends_at_most_40_links_a_day(): void
    {
        $users = User::factory()->count(41)->create();

        foreach ($users->take(40)->values() as $i => $user) {
            $this->fromIp('10.0.0.'.intdiv($i, 10))
                ->postJson('/api/auth/password-reset', ['email' => $user->email])
                ->assertOk();
        }

        $this->fromIp('10.0.0.9')
            ->postJson('/api/auth/password-reset', ['email' => $users->last()->email])
            ->assertTooManyRequests()
            ->assertJsonPath('message', 'Hoy no podemos enviar más enlaces. Inténtalo mañana.');
        Mail::assertSent(PasswordResetMail::class, 40);
    }

    public function test_one_connection_asks_for_at_most_10_links_a_day(): void
    {
        $users = User::factory()->count(11)->create();

        foreach ($users->take(10) as $user) {
            $this->postJson('/api/auth/password-reset', ['email' => $user->email])->assertOk();
        }

        $this->travel(61)->seconds();
        $this->postJson('/api/auth/password-reset', ['email' => $users->last()->email])
            ->assertTooManyRequests()
            ->assertJsonPath('message', 'Pediste demasiados enlaces hoy. Inténtalo mañana.');

        $url = Mail::sent(PasswordResetMail::class, fn (PasswordResetMail $mail) => $mail->hasTo($users->first()->email))
            ->first()->url;
        parse_str((string) parse_url($url, PHP_URL_QUERY), $query);
        $this->putJson('/api/auth/password', [
            'token' => $query['token'],
            'email' => $users->first()->email,
            'password' => 'new-password',
            'password_confirmation' => 'new-password',
        ])->assertOk();

        $this->fromIp('10.0.0.2')
            ->postJson('/api/auth/password-reset', ['email' => $users->last()->email])
            ->assertOk();

        $this->travel(1)->days();
        $this->fromIp('127.0.0.1')
            ->postJson('/api/auth/password-reset', ['email' => $users->first()->email])
            ->assertOk();
    }

    public function test_the_link_sets_a_new_password_once(): void
    {
        $user = User::factory()->create(['email' => 'ana@example.com']);
        $token = $this->askForToken('ana@example.com');
        $reset = fn () => $this->putJson('/api/auth/password', [
            'token' => $token,
            'email' => 'ana@example.com',
            'password' => 'new-password',
            'password_confirmation' => 'new-password',
        ]);

        $reset()->assertOk()->assertJsonPath('message', 'Contraseña actualizada. Inicia sesión.');
        $this->assertTrue(Hash::check('new-password', $user->fresh()->password));
        $this->assertGuest();

        $reset()->assertUnprocessable()->assertJsonPath('message', 'El enlace venció o ya se usó. Pide uno nuevo.');

        $this->postJson('/api/auth/session', ['email' => 'ana@example.com', 'password' => 'new-password'])->assertOk();
    }

    public function test_the_link_expires_after_15_minutes(): void
    {
        $user = User::factory()->create(['email' => 'ana@example.com']);
        $token = $this->askForToken('ana@example.com');

        $this->travel(16)->minutes();

        $this->putJson('/api/auth/password', [
            'token' => $token,
            'email' => 'ana@example.com',
            'password' => 'new-password',
            'password_confirmation' => 'new-password',
        ])->assertUnprocessable()->assertJsonPath('message', 'El enlace venció o ya se usó. Pide uno nuevo.');

        $this->assertTrue(Hash::check('password', $user->fresh()->password));
    }

    public function test_a_google_account_creates_its_first_password(): void
    {
        $user = User::factory()->create(['email' => 'ana@gmail.com', 'password' => null, 'google_id' => 'google-1']);
        $token = $this->askForToken('ana@gmail.com');

        $this->putJson('/api/auth/password', [
            'token' => $token,
            'email' => 'ana@gmail.com',
            'password' => 'new-password',
            'password_confirmation' => 'new-password',
        ])->assertOk();

        $this->assertTrue(Hash::check('new-password', $user->fresh()->password));
        $this->assertSame('google-1', $user->fresh()->google_id);
    }

    public function test_an_account_deactivated_after_the_email_cannot_change_its_password(): void
    {
        $user = User::factory()->create(['email' => 'ana@example.com']);
        $token = $this->askForToken('ana@example.com');
        $user->forceFill(['active' => false])->save();

        $this->putJson('/api/auth/password', [
            'token' => $token,
            'email' => 'ana@example.com',
            'password' => 'new-password',
            'password_confirmation' => 'new-password',
        ])->assertForbidden()->assertJsonPath('message', 'Tu cuenta está desactivada.');

        $this->assertTrue(Hash::check('password', $user->fresh()->password));
    }

    public function test_new_password_is_validated_in_spanish(): void
    {
        $this->putJson('/api/auth/password', [
            'token' => 'token',
            'email' => 'ana@example.com',
            'password' => 'short',
            'password_confirmation' => 'other',
        ])
            ->assertUnprocessable()
            ->assertJsonPath('errors.password.0', 'La contraseña debe tener al menos 8 caracteres.');

        $this->putJson('/api/auth/password', ['password' => 'new-password', 'password_confirmation' => 'new-password'])
            ->assertUnprocessable()
            ->assertJsonPath('message', 'El enlace no está completo. Pide uno nuevo.');
    }

    private function fromIp(string $ip): static
    {
        return $this->withServerVariables(['REMOTE_ADDR' => $ip]);
    }

    private function askForToken(string $email): string
    {
        $this->postJson('/api/auth/password-reset', ['email' => $email])->assertOk();

        $url = '';
        Mail::assertSent(PasswordResetMail::class, function (PasswordResetMail $mail) use (&$url) {
            $url = $mail->url;

            return true;
        });
        parse_str((string) parse_url($url, PHP_URL_QUERY), $query);

        return $query['token'];
    }
}
