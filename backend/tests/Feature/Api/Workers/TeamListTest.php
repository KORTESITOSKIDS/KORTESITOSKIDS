<?php

namespace Tests\Feature\Api\Workers;

use App\Models\StaffInvitation;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TeamListTest extends TestCase
{
    use InvitesStaff;
    use RefreshDatabase;

    private const TEAM = '/api/admin/workers';

    public function test_the_list_shows_invitations_first_then_active_and_then_turned_off_people(): void
    {
        $this->hiredWorker();
        $this->hiredWorker(['name' => 'Pedro Ruiz', 'email' => 'pedro@correo.com', 'active' => false]);
        $this->invite(['name' => 'Carlos Pérez', 'email' => 'carlos@correo.com'])->assertCreated();
        $this->invite(['name' => 'Bruno Díaz', 'email' => 'bruno@correo.com'])->assertCreated();
        StaffInvitation::query()->whereRelation('user', 'email', 'bruno@correo.com')->update(['expires_at' => now()->subMinute()]);
        User::factory()->create(['email' => 'cliente@correo.com']);

        $this->getJson(self::TEAM)
            ->assertOk()
            ->assertJsonPath('data.*.name', ['Bruno Díaz', 'Carlos Pérez', 'Ana Admin', 'Laura Gómez', 'Pedro Ruiz'])
            ->assertJsonPath('data.*.status', ['expired', 'pending', 'active', 'active', 'inactive'])
            ->assertJsonPath('data.*.role', ['worker', 'worker', 'admin', 'worker', 'worker'])
            ->assertJsonPath('data.2.worker_type', null)
            ->assertJsonPath('data.3.worker_type.name', 'Peluquero')
            ->assertJsonPath('data.3.invitation', null)
            ->assertJsonPath('data.1.invitation.client_account', false)
            ->assertJsonStructure(['data' => [['id', 'name', 'email', 'avatar', 'role', 'status', 'worker_type', 'invitation']]]);
    }

    public function test_a_client_waiting_to_accept_shows_the_role_it_was_invited_to(): void
    {
        User::factory()->create(['name' => 'Camila Rojas', 'email' => 'camila@correo.com']);
        $this->invite(['name' => 'Camila Rojas', 'email' => 'camila@correo.com'])->assertCreated();

        $this->getJson(self::TEAM)
            ->assertJsonPath('data.0.name', 'Camila Rojas')
            ->assertJsonPath('data.0.role', 'worker')
            ->assertJsonPath('data.0.status', 'pending')
            ->assertJsonPath('data.0.invitation.client_account', true)
            ->assertJsonCount(2, 'data');
    }

    public function test_only_admins_see_the_team(): void
    {
        $this->app['auth']->forgetGuards();
        $this->fromFrontend()->getJson(self::TEAM)->assertUnauthorized();

        foreach ([$this->hiredWorker(), User::factory()->create()] as $user) {
            $this->actingAs($user)->getJson(self::TEAM)->assertForbidden();
        }
    }
}
