<?php

namespace Tests\Feature\Api\Workers;

use App\Models\StaffInvitation;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class TeamMemberStatusTest extends TestCase
{
    use InvitesStaff;
    use RefreshDatabase;

    private const TEAM = '/api/admin/workers';

    public function test_a_turned_off_person_is_kept_and_is_turned_away_on_their_next_request(): void
    {
        $laura = $this->hiredWorker();

        $this->changeStatus($laura, false)
            ->assertOk()
            ->assertJsonPath('message', 'Desactivamos la cuenta de Laura Gómez. Ya no puede entrar ni aparece en las reservas.')
            ->assertJsonPath('data.status', 'inactive');

        $this->assertDatabaseHas('users', ['id' => $laura->id, 'active' => false, 'updated_by' => $this->admin->id]);
        $this->assertModelExists($laura->worker);
    }

    public function test_a_turned_off_admin_loses_the_panel(): void
    {
        $other = User::factory()->admin()->create();
        $this->changeStatus($other, false)->assertOk();

        $this->actingAs($other->fresh())->getJson(self::TEAM)
            ->assertForbidden()
            ->assertJsonPath('message', 'Tu cuenta está desactivada.');
    }

    public function test_a_turned_off_worker_loses_the_session_on_their_next_request(): void
    {
        $laura = $this->hiredWorker();
        $this->changeStatus($laura, false)->assertOk();

        $this->actingAs($laura->fresh())->fromFrontend()->getJson('/api/worker/schedule')
            ->assertForbidden()
            ->assertJsonPath('message', 'Tu cuenta está desactivada.');
        $this->assertGuest('web');

        $this->app['auth']->forgetGuards();
        $this->getJson('/api/worker/schedule')->assertUnauthorized();
    }

    public function test_someone_else_can_sign_in_where_a_turned_off_account_was_open(): void
    {
        $andres = $this->hiredWorker(['name' => 'Andrés Ruiz', 'email' => 'andres@correo.com', 'active' => false]);
        $laura = $this->hiredWorker();

        $this->actingAs($andres)->fromFrontend()->postJson('/api/auth/password-reset', ['email' => $laura->email])->assertOk();
        $this->actingAs($andres)->postJson('/api/auth/session', ['email' => $laura->email, 'password' => 'password'])->assertOk();
        $this->assertAuthenticatedAs($laura, 'web');
    }

    public function test_a_person_comes_back_with_the_same_type(): void
    {
        $laura = $this->hiredWorker(['active' => false]);

        $this->changeStatus($laura, true)
            ->assertOk()
            ->assertJsonPath('message', 'Reactivamos la cuenta de Laura Gómez.')
            ->assertJsonPath('data.status', 'active')
            ->assertJsonPath('data.worker_type.code', 'hairdresser');
    }

    public function test_turning_someone_off_or_back_on_asks_for_your_password(): void
    {
        $tomas = User::factory()->admin()->create(['name' => 'Tomás Rincón']);
        $laura = $this->hiredWorker();

        foreach ([$tomas, $laura] as $member) {
            foreach (['desactivar' => false, 'reactivar' => true] as $action => $active) {
                $this->changeStatus($member, $active, ['current_password' => ''])
                    ->assertUnprocessable()
                    ->assertJsonPath('message', "Escribe tu contraseña para {$action} una cuenta.")
                    ->assertJsonValidationErrors('current_password');
                $this->changeStatus($member, $active, ['current_password' => 'otra-clave'])
                    ->assertUnprocessable()
                    ->assertJsonPath('message', 'La contraseña no es correcta.');
                $this->assertSame(! $active, $member->fresh()->active);

                $this->changeStatus($member, $active)->assertOk()->assertJsonPath('data.status', $active ? 'active' : 'inactive');
                $this->travel(1)->minutes();
            }
        }
    }

    public function test_the_sixth_try_in_a_minute_is_turned_away(): void
    {
        $tomas = User::factory()->admin()->create(['active' => false]);

        for ($try = 1; $try <= 5; $try++) {
            $this->changeStatus($tomas, true, ['current_password' => 'otra-clave'])->assertUnprocessable();
        }

        $this->changeStatus($tomas, true)
            ->assertTooManyRequests()
            ->assertJsonPath('message', 'Demasiados intentos. Espera un momento e inténtalo de nuevo.');
        $this->assertFalse($tomas->fresh()->active);
    }

    public function test_nobody_turns_off_their_own_account(): void
    {
        $this->changeStatus($this->admin, false)
            ->assertConflict()
            ->assertJsonPath('message', 'No puedes desactivar tu propia cuenta.');

        $this->assertTrue($this->admin->fresh()->active);
    }

    public function test_the_last_active_admin_stays_on(): void
    {
        $other = User::factory()->admin()->create();
        // Two admins turning each other off at once: the other request already turned this one off.
        User::query()->whereKey($this->admin->id)->update(['active' => false]);

        $this->changeStatus($other, false)
            ->assertConflict()
            ->assertJsonPath('message', 'Debe quedar al menos un administrador activo.');

        $this->assertTrue($other->fresh()->active);
    }

    public function test_turning_off_an_admin_cancels_the_invitations_they_sent(): void
    {
        $other = User::factory()->admin()->create();
        $this->fromFrontend()->actingAs($other)->postJson(self::ENDPOINT, [
            'name' => 'Carlos Pérez',
            'email' => 'carlos@correo.com',
            'role' => 'worker',
            'worker_type_id' => $this->hairdresser()->id,
        ])->assertCreated();
        $this->invite()->assertCreated();

        $this->changeStatus($other, false)->assertOk();

        $this->assertDatabaseMissing('users', ['email' => 'carlos@correo.com']);
        $this->assertSame(1, StaffInvitation::query()->count());
        $this->assertDatabaseHas('users', ['email' => 'laura@correo.com']);
    }

    public function test_a_pending_invitation_is_canceled_or_resent_instead(): void
    {
        $this->invite()->assertCreated();
        $laura = User::query()->where('email', 'laura@correo.com')->firstOrFail();

        $this->changeStatus($laura, false)
            ->assertConflict()
            ->assertJsonPath('message', 'Esta persona todavía no acepta su invitación. Puedes cancelarla.');
        $this->changeStatus($laura, true)
            ->assertConflict()
            ->assertJsonPath('message', 'Esta persona todavía no acepta su invitación. Puedes reenviarla.');
    }

    public function test_the_status_is_required_and_only_admins_change_it(): void
    {
        $laura = $this->hiredWorker();

        $this->fromFrontend()->actingAs($this->admin)->putJson(self::TEAM.'/status/'.$laura->id, [])
            ->assertUnprocessable()
            ->assertJsonPath('message', 'Elige si la cuenta queda activa o desactivada.');

        foreach ([$laura, User::factory()->create()] as $user) {
            $this->actingAs($user)->putJson(self::TEAM.'/status/'.$laura->id, ['active' => false])->assertForbidden();
        }
    }

    private function changeStatus(User $member, bool $active, array $extra = []): TestResponse
    {
        return $this->fromFrontend()->actingAs($this->admin)->putJson(self::TEAM.'/status/'.$member->id, ['active' => $active, 'current_password' => 'password', ...$extra]);
    }
}
