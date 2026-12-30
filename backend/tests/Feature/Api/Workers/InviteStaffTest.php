<?php

namespace Tests\Feature\Api\Workers;

use App\Enums\Role;
use App\Mail\Workers\AdminInvited\AdminInvitedMail;
use App\Mail\Workers\WorkerAccessGranted\WorkerAccessGrantedMail;
use App\Mail\Workers\WorkerInvitation\WorkerInvitationMail;
use App\Models\StaffInvitation;
use App\Models\User;
use App\Models\WorkerType;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Symfony\Component\Mailer\Exception\TransportException;
use Tests\TestCase;

class InviteStaffTest extends TestCase
{
    use InvitesStaff;
    use RefreshDatabase;

    public function test_admin_invites_a_new_worker_with_an_account_that_stays_off(): void
    {
        $response = $this->invite(['email' => '  LAURA@Correo.com '])
            ->assertCreated()
            ->assertJsonPath('message', 'Invitamos a Laura Gómez. El enlace vence en 48 horas.')
            ->assertJsonPath('data.role', 'worker')
            ->assertJsonPath('data.email', 'laura@correo.com')
            ->assertJsonPath('data.client_account', false)
            ->assertJsonPath('data.worker_type.code', 'hairdresser')
            ->assertJsonPath('data.expires_at', now()->addHours(48)->toJSON())
            ->assertJsonMissingPath('data.code_hash');

        $user = User::query()->where('email', 'laura@correo.com')->firstOrFail();
        $this->assertSame(Role::Worker, $user->role);
        $this->assertFalse($user->active);
        $this->assertNull($user->password);
        $this->assertSame('invitation', $user->creation_source);
        $this->assertSame($this->admin->id, $user->created_by);
        $this->assertSame($this->hairdresser()->id, $user->worker->worker_type_id);

        $invitation = $user->staffInvitation;
        $this->assertSame($response->json('data.id'), $invitation->id);
        $this->assertSame($this->admin->id, $invitation->invited_by);

        Mail::assertSent(WorkerInvitationMail::class, function (WorkerInvitationMail $mail) use ($invitation) {
            return $mail->hasTo('laura@correo.com')
                && $mail->role === 'peluquero'
                && $mail->inviter === 'Ana Admin'
                && str_starts_with($mail->url, config('app.frontend_url').'/invitation?code=')
                && hash('sha256', $this->codeFrom($mail->url)) === $invitation->code_hash;
        });
    }

    public function test_an_existing_client_keeps_its_account_until_it_accepts(): void
    {
        $client = User::factory()->create(['name' => 'Camila Ruiz', 'email' => 'camila@correo.com']);
        $manicurist = WorkerType::query()->forceCreate(['code' => 'manicurist', 'name' => 'Manicurista']);

        $this->invite(['name' => 'Otro nombre', 'email' => 'camila@correo.com', 'worker_type_id' => $manicurist->id])
            ->assertCreated()
            ->assertJsonPath('message', 'Invitamos a Camila Ruiz. Su correo ya era de un cliente: seguirá como cliente hasta que acepte.')
            ->assertJsonPath('data.client_account', true)
            ->assertJsonPath('data.worker_type.code', 'manicurist');

        $client->refresh();
        $this->assertSame(Role::Client, $client->role);
        $this->assertTrue($client->active);
        $this->assertTrue(Hash::check('password', $client->password));
        $this->assertSame($manicurist->id, $client->worker->worker_type_id);
        Mail::assertSent(WorkerAccessGrantedMail::class, fn ($mail) => $mail->hasTo('camila@correo.com') && $mail->role === 'manicurista');
        Mail::assertNotSent(WorkerInvitationMail::class);
    }

    public function test_an_unverified_client_account_is_reused(): void
    {
        $unverified = User::factory()->unverified()->create(['email' => 'laura@correo.com']);

        $this->invite()->assertCreated()->assertJsonPath('data.client_account', false);

        $user = User::query()->where('email', 'laura@correo.com')->sole();
        $this->assertSame($unverified->id, $user->id);
        $this->assertSame(Role::Worker, $user->role);
        $this->assertFalse($user->active);
        $this->assertNull($user->password);
        Mail::assertSent(WorkerInvitationMail::class);
    }

    public function test_staff_and_pending_invitations_cannot_be_invited_again(): void
    {
        User::factory()->worker()->create(['email' => 'carlos@correo.com']);

        $this->invite(['email' => 'carlos@correo.com'])->assertStatus(409)
            ->assertJsonPath('message', 'Esta persona ya es parte del equipo. Si está desactivada, reactívala desde su página.');
        $this->invite(['email' => $this->admin->email])->assertStatus(409);

        $this->invite()->assertCreated();
        $this->invite()->assertStatus(409)
            ->assertJsonPath('message', 'Esta persona ya tiene una invitación pendiente. Puedes reenviarla.');

        $this->assertSame(1, StaffInvitation::query()->count());
        Mail::assertSentCount(1);
    }

    public function test_inviting_an_admin_asks_for_the_password_and_warns_the_other_admins(): void
    {
        $other = User::factory()->admin()->create(['email' => 'otro@correo.com']);
        User::factory()->admin()->create(['email' => 'apagado@correo.com', 'active' => false]);
        $payload = ['name' => 'María León', 'email' => 'maria@correo.com', 'role' => 'admin', 'worker_type_id' => null];

        $this->invite($payload)->assertUnprocessable()
            ->assertJsonPath('message', 'Escribe tu contraseña para invitar a un administrador.');
        $this->invite([...$payload, 'current_password' => 'otra-clave'])->assertUnprocessable()
            ->assertJsonPath('errors.current_password.0', 'La contraseña no es correcta.');

        $this->invite([...$payload, 'current_password' => 'password'])
            ->assertCreated()
            ->assertJsonPath('data.role', 'admin')
            ->assertJsonPath('data.worker_type', null);

        $maria = User::query()->where('email', 'maria@correo.com')->firstOrFail();
        $this->assertSame(Role::Admin, $maria->role);
        $this->assertNull($maria->worker);
        Mail::assertSent(WorkerInvitationMail::class, fn ($mail) => $mail->hasTo('maria@correo.com') && $mail->role === 'administrador');
        Mail::assertSent(AdminInvitedMail::class, 1);
        Mail::assertSent(AdminInvitedMail::class, fn ($mail) => $mail->hasTo($other->email)
            && $mail->email === 'maria@correo.com' && $mail->inviter === 'Ana Admin');
    }

    public function test_the_sixth_try_in_a_minute_is_turned_away(): void
    {
        $payload = ['name' => 'María León', 'email' => 'maria@correo.com', 'role' => 'admin', 'worker_type_id' => null];

        for ($try = 1; $try <= 5; $try++) {
            $this->invite([...$payload, 'current_password' => 'otra-clave'])->assertUnprocessable();
        }

        $this->invite([...$payload, 'current_password' => 'password'])
            ->assertTooManyRequests()
            ->assertJsonPath('message', 'Demasiados intentos. Espera un momento e inténtalo de nuevo.');
        $this->assertDatabaseMissing('users', ['email' => 'maria@correo.com']);

        $this->travel(1)->minutes();
        $this->invite([...$payload, 'current_password' => 'password'])->assertCreated();
    }

    public function test_the_form_is_validated(): void
    {
        $inactive = WorkerType::query()->forceCreate(['code' => 'old', 'name' => 'Antiguo', 'active' => false]);

        $this->invite(['worker_type_id' => null])->assertUnprocessable()
            ->assertJsonPath('message', 'Elige el tipo de trabajador.');
        $this->invite(['worker_type_id' => 'no-es-uuid'])->assertUnprocessable()
            ->assertJsonValidationErrors(['worker_type_id' => 'Elige el tipo de trabajador.']);
        $this->invite(['worker_type_id' => $inactive->id])->assertUnprocessable()
            ->assertJsonPath('message', 'Ese tipo de trabajador no está disponible.');
        $this->invite(['role' => 'client'])->assertUnprocessable()
            ->assertJsonPath('message', 'Elige si será trabajador o administrador.');
        $this->invite(['email' => 'no-es-correo', 'name' => ''])->assertUnprocessable()
            ->assertJsonValidationErrors(['name', 'email']);

        $this->assertSame(1, User::query()->count());
        Mail::assertNothingSent();
    }

    public function test_only_admins_can_invite(): void
    {
        $this->fromFrontend()->postJson(self::ENDPOINT, [])->assertUnauthorized();

        foreach ([User::factory()->worker()->create(), User::factory()->create()] as $user) {
            $this->actingAs($user)->postJson(self::ENDPOINT, [])->assertForbidden();
        }
    }

    public function test_no_more_than_ten_team_emails_go_out_per_day(): void
    {
        foreach (range(1, 10) as $number) {
            $this->invite(['email' => "persona{$number}@correo.com"])->assertCreated();
            $this->travel(1)->minutes();
        }

        $this->invite(['email' => 'once@correo.com'])->assertStatus(429)
            ->assertJsonPath('message', 'Hoy ya enviamos las 10 invitaciones del día. Podrás invitar mañana.');
        $this->assertDatabaseMissing('users', ['email' => 'once@correo.com']);

        $this->travelTo(Carbon::parse('2026-12-11 00:05', 'America/Bogota'));
        $this->invite(['email' => 'once@correo.com'])->assertCreated();
        Mail::assertSentCount(11);
    }

    public function test_a_failed_email_leaves_nothing_saved(): void
    {
        Mail::shouldReceive('to')->andThrow(new TransportException('down'));

        $this->invite()->assertStatus(500)
            ->assertJsonPath('message', 'No pudimos enviar la invitación. Inténtalo de nuevo en unos minutos.');

        $this->assertDatabaseMissing('users', ['email' => 'laura@correo.com']);
        $this->assertSame(0, StaffInvitation::query()->count());
    }
}
