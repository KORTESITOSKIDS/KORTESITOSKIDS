<?php

namespace Tests\Feature\Api\Workers;

use App\Mail\Workers\WorkerAccessGranted\WorkerAccessGrantedMail;
use App\Mail\Workers\WorkerInvitation\WorkerInvitationMail;
use App\Models\StaffInvitation;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class InvitationCheckTest extends TestCase
{
    use InvitesStaff;
    use RefreshDatabase;

    private const CHECK = '/api/invitation-check';

    private const INVALID = 'El enlace no es válido o ya se usó. Si ya creaste tu cuenta, inicia sesión.';

    public function test_it_shows_who_was_invited_and_what_to_fill_in(): void
    {
        $code = $this->invitationCode();

        $this->fromFrontend()->postJson(self::CHECK, ['code' => $code])
            ->assertOk()
            ->assertExactJson([
                'success' => true,
                'message' => 'Operación exitosa.',
                'code' => 200,
                'data' => [
                    'name' => 'Laura Gómez',
                    'email' => 'laura@correo.com',
                    'role' => 'worker',
                    'worker_type' => ['code' => 'hairdresser', 'name' => 'Peluquero'],
                    'client_account' => false,
                    'needs_phone' => true,
                    'needs_password' => true,
                    'expires_at' => now()->addHours(48)->toJSON(),
                ],
            ]);
    }

    public function test_a_client_is_asked_only_for_what_it_lacks(): void
    {
        User::factory()->create(['email' => 'camila@correo.com']);
        User::factory()->create(['email' => 'google@correo.com', 'password' => null]);

        $camila = $this->invitationCode(['email' => 'camila@correo.com'], WorkerAccessGrantedMail::class);
        $this->fromFrontend()->postJson(self::CHECK, ['code' => $camila])
            ->assertJsonPath('data.client_account', true)
            ->assertJsonPath('data.needs_phone', false)
            ->assertJsonPath('data.needs_password', false);

        $google = $this->invitationCode(['email' => 'google@correo.com'], WorkerAccessGrantedMail::class);
        $this->postJson(self::CHECK, ['code' => $google])
            ->assertJsonPath('data.needs_phone', false)
            ->assertJsonPath('data.needs_password', true);
    }

    public function test_links_that_no_longer_work_are_rejected(): void
    {
        $this->fromFrontend()->postJson(self::CHECK, [])->assertUnprocessable()->assertJsonPath('message', self::INVALID);
        $this->postJson(self::CHECK, ['code' => str_repeat('a', 64)])->assertUnprocessable()->assertJsonPath('message', self::INVALID);

        $old = $this->invitationCode();
        $invitation = StaffInvitation::query()->sole();
        $this->actingAs($this->admin)->putJson(self::ENDPOINT.'/'.$invitation->id)->assertOk();
        $this->postJson(self::CHECK, ['code' => $old])->assertUnprocessable()->assertJsonPath('message', self::INVALID);

        $current = $this->codeFrom(Mail::sent(WorkerInvitationMail::class)->last()->url);
        $this->travel(49)->hours();
        $this->postJson(self::CHECK, ['code' => $current])->assertUnprocessable()
            ->assertJsonPath('message', 'El enlace venció. Pide al administrador que te lo reenvíe.');

        $this->travel(-49)->hours();
        $invitation->forceFill(['accepted_at' => now()])->save();
        $this->postJson(self::CHECK, ['code' => $current])->assertUnprocessable()->assertJsonPath('message', self::INVALID);
    }

    public function test_a_canceled_invitation_no_longer_works(): void
    {
        $code = $this->invitationCode();
        $this->actingAs($this->admin)->deleteJson(self::ENDPOINT.'/'.StaffInvitation::query()->sole()->id)->assertOk();

        $this->postJson(self::CHECK, ['code' => $code])->assertUnprocessable()->assertJsonPath('message', self::INVALID);
    }

    public function test_guessing_links_is_slowed_down(): void
    {
        foreach (range(1, 10) as $attempt) {
            $this->fromFrontend()->postJson(self::CHECK, ['code' => "intento-{$attempt}"])->assertUnprocessable();
        }

        $this->postJson(self::CHECK, ['code' => 'intento-11'])->assertTooManyRequests()
            ->assertJsonPath('message', 'Demasiados intentos. Espera un momento e inténtalo de nuevo.');
    }
}
