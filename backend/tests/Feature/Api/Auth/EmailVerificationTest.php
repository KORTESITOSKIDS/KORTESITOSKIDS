<?php

namespace Tests\Feature\Api\Auth;

use App\Mail\Auth\VerificationCode\VerificationCodeMail;
use App\Models\EmailVerificationCode;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Tests\TestCase;

class EmailVerificationTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();
        $this->fromFrontend();
        Mail::fake();
        $this->travelTo(Carbon::parse('2026-12-03 15:00', 'America/Bogota'));
        $this->user = User::factory()->unverified()->create(['email' => 'ana@example.com']);
    }

    private function logIn(string $password = 'password')
    {
        return $this->postJson('/api/auth/session', ['email' => 'ana@example.com', 'password' => $password]);
    }

    private function sentCode(): string
    {
        $code = null;
        Mail::assertSent(VerificationCodeMail::class, function (VerificationCodeMail $mail) use (&$code) {
            $code = $mail->code;

            return $mail->hasTo('ana@example.com');
        });

        return $code;
    }

    private function verify(string $code)
    {
        return $this->postJson('/api/auth/verification', ['code' => $code]);
    }

    private function wrongCode(): string
    {
        return $this->sentCode() === '000000' ? '111111' : '000000';
    }

    public function test_unverified_user_gets_a_code_instead_of_a_session(): void
    {
        $this->logIn()
            ->assertOk()
            ->assertJsonPath('message', 'Te enviamos un código a tu correo.')
            ->assertJsonPath('data.verification.email', 'ana@example.com')
            ->assertJsonPath('data.verification.resend_in', 300);

        $this->assertGuest();
        Mail::assertSent(VerificationCodeMail::class, 1);
    }

    public function test_code_is_stored_hashed(): void
    {
        $this->logIn();

        $record = EmailVerificationCode::query()->sole();
        $this->assertNotSame($this->sentCode(), $record->code_hash);
        $this->assertTrue(Hash::check($this->sentCode(), $record->code_hash));
    }

    public function test_logging_in_again_within_five_minutes_sends_no_new_code(): void
    {
        $this->logIn();
        $this->travel(2)->minutes();

        $this->logIn()
            ->assertOk()
            ->assertJsonPath('message', 'Escribe el código que te enviamos a tu correo.')
            ->assertJsonPath('data.verification.resend_in', 180);

        Mail::assertSent(VerificationCodeMail::class, 1);
    }

    public function test_wrong_password_sends_no_code(): void
    {
        $this->logIn('wrong-password')->assertUnprocessable();

        Mail::assertNothingSent();
    }

    public function test_pending_verification_shows_the_email(): void
    {
        $this->logIn();

        $this->getJson('/api/auth/verification')
            ->assertOk()
            ->assertJsonPath('data.email', 'ana@example.com')
            ->assertJsonPath('data.resend_in', 300);
    }

    public function test_without_a_pending_code_answers_404(): void
    {
        $this->getJson('/api/auth/verification')
            ->assertNotFound()
            ->assertJsonPath('message', 'No encontramos lo que buscas.');
    }

    public function test_correct_code_verifies_the_email_and_logs_in(): void
    {
        $this->logIn();

        $this->verify($this->sentCode())
            ->assertOk()
            ->assertJsonPath('message', 'Correo verificado.')
            ->assertJsonPath('data.id', $this->user->id);

        $this->assertAuthenticatedAs($this->user);
        $this->assertNotNull($this->user->refresh()->email_verified_at);
        $this->assertNotNull(EmailVerificationCode::query()->sole()->used_at);
    }

    public function test_wrong_code_shows_the_attempts_left(): void
    {
        $this->logIn();

        $this->verify($this->wrongCode())
            ->assertUnprocessable()
            ->assertJsonPath('message', 'El código no es correcto. Te quedan 4 intentos.')
            ->assertJsonPath('errors.code.0', 'El código no es correcto. Te quedan 4 intentos.');

        $this->assertGuest();
    }

    public function test_fifth_wrong_attempt_blocks_the_code(): void
    {
        $this->logIn();
        $wrong = $this->wrongCode();

        foreach ([4, 3, 2] as $left) {
            $this->verify($wrong)->assertJsonPath('message', "El código no es correcto. Te quedan {$left} intentos.");
        }
        $this->verify($wrong)->assertJsonPath('message', 'El código no es correcto. Te queda 1 intento.');

        $this->verify($wrong)
            ->assertStatus(429)
            ->assertJsonPath('code', 429)
            ->assertJsonPath('message', 'Usaste todos los intentos. Pide un código nuevo.');

        $this->verify($this->sentCode())->assertStatus(429);
        $this->assertGuest();
    }

    public function test_expired_code_is_rejected(): void
    {
        $this->logIn();
        $this->travel(16)->minutes();

        $this->verify($this->sentCode())
            ->assertUnprocessable()
            ->assertJsonPath('message', 'El código venció. Pide uno nuevo.');
    }

    public function test_code_must_have_six_digits(): void
    {
        $this->logIn();

        $this->verify('123')
            ->assertUnprocessable()
            ->assertJsonPath('message', 'El código tiene 6 dígitos.');
    }

    public function test_resend_waits_five_minutes(): void
    {
        $this->logIn();

        $this->postJson('/api/auth/verification/code')
            ->assertStatus(429)
            ->assertJsonPath('message', 'Espera 5 minutos para pedir otro código.');

        $this->travel(5)->minutes();

        $this->postJson('/api/auth/verification/code')
            ->assertOk()
            ->assertJsonPath('message', 'Te enviamos un código nuevo.')
            ->assertJsonPath('data.resend_in', 300);

        Mail::assertSent(VerificationCodeMail::class, 2);
    }

    public function test_only_the_newest_code_works(): void
    {
        $this->logIn();
        $first = $this->sentCode();
        $this->travel(5)->minutes();
        $this->postJson('/api/auth/verification/code')->assertOk();

        $newest = null;
        Mail::assertSent(VerificationCodeMail::class, function (VerificationCodeMail $mail) use (&$newest) {
            $newest = $mail->code;

            return true;
        });

        if ($first !== $newest) {
            $this->verify($first)->assertUnprocessable();
        }
        $this->verify($newest)->assertOk();
    }

    public function test_daily_limit_per_account(): void
    {
        foreach (range(1, 5) as $i) {
            $this->user->emailVerificationCodes()->create(['code_hash' => 'x', 'expires_at' => now()->subMinute()]);
        }

        $this->logIn()
            ->assertOk()
            ->assertJsonPath('message', 'Escribe el código que te enviamos a tu correo.')
            ->assertJsonPath('data.verification.resend_in', null);

        $this->travel(5)->minutes();

        $this->postJson('/api/auth/verification/code')
            ->assertStatus(429)
            ->assertJsonPath('message', 'Llegaste al límite de códigos por hoy. Inténtalo mañana.');

        Mail::assertNothingSent();
    }

    public function test_daily_limit_for_the_whole_app_protects_the_email_quota(): void
    {
        $other = User::factory()->create();
        EmailVerificationCode::insert(array_map(fn () => [
            'id' => (string) Str::uuid7(),
            'user_id' => $other->id,
            'code_hash' => 'x',
            'expires_at' => now(),
            'created_at' => now(),
            'updated_at' => now(),
        ], range(1, 250)));

        $this->logIn()
            ->assertOk()
            ->assertJsonPath('data.verification.resend_in', null);

        Mail::assertNothingSent();
    }

    public function test_the_day_resets_at_midnight_in_colombia(): void
    {
        foreach (range(1, 5) as $i) {
            $this->user->emailVerificationCodes()->create(['code_hash' => 'x', 'expires_at' => now()->subMinute()]);
        }

        $this->travelTo(Carbon::parse('2026-12-04 00:01', 'America/Bogota'));

        $this->logIn()->assertJsonPath('message', 'Te enviamos un código a tu correo.');
        Mail::assertSent(VerificationCodeMail::class, 1);
    }

    public function test_unverified_user_with_an_old_session_is_blocked(): void
    {
        $this->actingAs($this->user)
            ->getJson('/api/auth/session')
            ->assertForbidden()
            ->assertJsonPath('message', 'Verifica tu correo para continuar.');
    }
}
