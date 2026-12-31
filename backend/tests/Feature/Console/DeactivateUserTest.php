<?php

namespace Tests\Feature\Console;

use App\Actions\Workers\InviteStaff;
use App\Models\StaffInvitation;
use App\Models\User;
use App\Models\WorkerType;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class DeactivateUserTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_deactivated_account_cannot_log_in_or_keep_using_the_app(): void
    {
        $user = User::factory()->create(['email' => 'laura@example.com']);

        $this->artisan('app:deactivate-user', ['email' => ' LAURA@example.com '])
            ->expectsConfirmation("¿Desactivar la cuenta de {$user->name} (laura@example.com)?", 'yes')
            ->expectsOutputToContain('Cuenta desactivada: ya no puede iniciar sesión.')
            ->assertSuccessful();

        $this->assertFalse($user->fresh()->active);

        $this->actingAs($user->fresh())
            ->getJson('/api/auth/session')
            ->assertForbidden()
            ->assertJsonPath('message', 'Tu cuenta está desactivada.');

        $this->app['auth']->forgetGuards();
        $this->fromFrontend();
        $this->postJson('/api/auth/session', ['email' => 'laura@example.com', 'password' => 'password'])
            ->assertUnprocessable();
        $this->assertGuest();
    }

    public function test_answering_no_changes_nothing(): void
    {
        $user = User::factory()->create(['email' => 'laura@example.com']);

        $this->artisan('app:deactivate-user', ['email' => 'laura@example.com'])
            ->expectsConfirmation("¿Desactivar la cuenta de {$user->name} (laura@example.com)?", 'no')
            ->expectsOutputToContain('No se cambió nada.')
            ->assertSuccessful();

        $this->assertTrue($user->fresh()->active);
    }

    public function test_an_account_that_is_already_deactivated_is_left_as_is(): void
    {
        User::factory()->create(['email' => 'laura@example.com', 'active' => false]);

        $this->artisan('app:deactivate-user', ['email' => 'laura@example.com'])
            ->expectsOutputToContain('La cuenta ya estaba desactivada.')
            ->assertSuccessful();
    }

    public function test_the_last_active_admin_stays_on(): void
    {
        $ana = User::factory()->admin()->create(['email' => 'ana@example.com']);
        User::factory()->admin()->create(['active' => false]);

        $this->artisan('app:deactivate-user', ['email' => 'ana@example.com'])
            ->expectsConfirmation("¿Desactivar la cuenta de {$ana->name} (ana@example.com)?", 'yes')
            ->expectsOutputToContain('Debe quedar al menos un administrador activo.')
            ->assertFailed();

        $this->assertTrue($ana->fresh()->active);
    }

    public function test_turning_off_an_admin_cancels_the_invitations_they_sent(): void
    {
        $ana = User::factory()->admin()->create(['email' => 'ana@example.com']);
        User::factory()->admin()->create();
        $this->invite('carlos@example.com', $ana);

        $this->artisan('app:deactivate-user', ['email' => 'ana@example.com'])
            ->expectsConfirmation("¿Desactivar la cuenta de {$ana->name} (ana@example.com)?", 'yes')
            ->expectsOutputToContain('Cuenta desactivada: ya no puede iniciar sesión.')
            ->assertSuccessful();

        $this->assertFalse($ana->fresh()->active);
        $this->assertDatabaseMissing('users', ['email' => 'carlos@example.com']);
        $this->assertSame(0, StaffInvitation::query()->count());
    }

    public function test_an_account_whose_invitation_is_pending_is_canceled_from_the_panel(): void
    {
        $this->invite('laura@example.com', User::factory()->admin()->create());

        $this->artisan('app:deactivate-user', ['email' => 'laura@example.com'])
            ->expectsOutputToContain('Esta persona todavía no acepta su invitación. Cancélala desde «Equipo».')
            ->assertFailed();

        $this->assertSame(1, StaffInvitation::query()->count());
    }

    public function test_an_unknown_email_fails(): void
    {
        $this->artisan('app:deactivate-user', ['email' => 'nadie@example.com'])
            ->expectsOutputToContain('No existe una cuenta con ese correo.')
            ->assertFailed();
    }

    private function invite(string $email, User $admin): void
    {
        Mail::fake();
        app(InviteStaff::class)->handle([
            'name' => 'Laura Gómez',
            'email' => $email,
            'role' => 'worker',
            'worker_type_id' => WorkerType::query()->where('code', 'hairdresser')->value('id'),
        ], $admin);
    }
}
