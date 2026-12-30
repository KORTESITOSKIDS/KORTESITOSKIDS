<?php

namespace Tests\Feature\Api\Workers;

use App\Actions\Workers\AcceptInvitation;
use App\Models\Service;
use App\Models\User;
use App\Models\WorkerType;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class TeamMemberTest extends TestCase
{
    use InvitesStaff;
    use RefreshDatabase;

    private const TEAM = '/api/admin/workers';

    public function test_admin_sees_a_person_with_the_services_they_do(): void
    {
        $laura = $this->hiredWorker(['phone' => '3001234567']);
        foreach (['Peinado', 'Corte infantil'] as $name) {
            $this->service($name)->workers()->attach($laura->worker->id);
        }
        $this->service('Manicure');

        $this->fromFrontend()->actingAs($this->admin)->getJson(self::TEAM.'/'.$laura->id)
            ->assertOk()
            ->assertJsonPath('data.name', 'Laura Gómez')
            ->assertJsonPath('data.status', 'active')
            ->assertJsonPath('data.phone.iso_code', 'CO')
            ->assertJsonPath('data.phone.number', '3001234567')
            ->assertJsonPath('data.services.*.name', ['Corte infantil', 'Peinado'])
            ->assertJsonStructure(['data' => ['services' => [['slug', 'name']]]]);
    }

    public function test_a_pending_person_shows_the_invitation_and_no_phone(): void
    {
        $id = $this->invite()->json('data.id');
        $user = User::query()->where('email', 'laura@correo.com')->firstOrFail();

        $this->getJson(self::TEAM.'/'.$user->id)
            ->assertOk()
            ->assertJsonPath('data.status', 'pending')
            ->assertJsonPath('data.invitation.id', $id)
            ->assertJsonPath('data.invitation.expires_at', now()->addHours(48)->toJSON())
            ->assertJsonPath('data.phone', null)
            ->assertJsonPath('data.services', [])
            ->assertJsonPath('data.member_since', null)
            ->assertJsonPath('data.invited_by', null);
    }

    public function test_someone_who_accepted_is_a_member_since_that_day_and_shows_who_invited_them(): void
    {
        $code = $this->invitationCode();
        $this->travel(2)->days();
        $laura = app(AcceptInvitation::class)->handle(['code' => $code, 'password' => 'tijeras-azules']);

        $this->fromFrontend()->actingAs($this->admin)->getJson(self::TEAM.'/'.$laura->id)
            ->assertOk()
            ->assertJsonPath('data.member_since', now()->toJSON())
            ->assertJsonPath('data.invited_by', 'Ana Admin');
    }

    public function test_someone_added_without_an_invitation_is_a_member_since_their_account_was_made(): void
    {
        $laura = $this->hiredWorker();
        $this->travel(5)->days();

        $this->fromFrontend()->actingAs($this->admin)->getJson(self::TEAM.'/'.$laura->id)
            ->assertOk()
            ->assertJsonPath('data.member_since', $laura->created_at->toJSON())
            ->assertJsonPath('data.invited_by', null);
    }

    public function test_someone_outside_the_team_is_not_found(): void
    {
        $client = User::factory()->create();
        $this->fromFrontend()->actingAs($this->admin);

        $this->getJson(self::TEAM.'/'.$client->id)->assertNotFound();
        $this->getJson(self::TEAM.'/'.Str::uuid7())->assertNotFound();
        $this->putJson(self::TEAM.'/'.$client->id, ['name' => 'Otro'])->assertNotFound();
    }

    public function test_admin_renames_a_person_and_changes_their_type(): void
    {
        $laura = $this->hiredWorker();
        $barber = WorkerType::query()->where('code', 'barber')->firstOrFail();

        $this->fromFrontend()->actingAs($this->admin)
            ->putJson(self::TEAM.'/'.$laura->id, ['name' => 'Laura Gómez Ruiz', 'worker_type_id' => $barber->id])
            ->assertOk()
            ->assertJsonPath('message', 'Guardamos los datos de Laura Gómez Ruiz.')
            ->assertJsonPath('data.name', 'Laura Gómez Ruiz')
            ->assertJsonPath('data.worker_type.code', 'barber');

        $this->assertDatabaseHas('users', ['id' => $laura->id, 'name' => 'Laura Gómez Ruiz', 'updated_by' => $this->admin->id]);
    }

    public function test_admin_writes_a_description_of_up_to_160_characters(): void
    {
        $laura = $this->hiredWorker();
        $this->fromFrontend()->actingAs($this->admin);
        $path = self::TEAM.'/'.$laura->id;

        $this->putJson($path, ['name' => 'Laura Gómez', 'bio' => '  Especialista en cortes para bebés.  '])
            ->assertOk()
            ->assertJsonPath('data.bio', 'Especialista en cortes para bebés.');
        $this->assertDatabaseHas('workers', ['user_id' => $laura->id, 'bio' => 'Especialista en cortes para bebés.', 'updated_by' => $this->admin->id]);

        $this->putJson($path, ['name' => 'Laura Gómez'])->assertOk()->assertJsonPath('data.bio', 'Especialista en cortes para bebés.');
        $this->putJson($path, ['name' => 'Laura Gómez', 'bio' => str_repeat('ñ', 160)])->assertOk();
        $this->putJson($path, ['name' => 'Laura Gómez', 'bio' => str_repeat('ñ', 161)])
            ->assertUnprocessable()
            ->assertJsonPath('message', 'La descripción puede tener hasta 160 caracteres.');
        $this->putJson($path, ['name' => 'Laura Gómez', 'bio' => ''])->assertOk()->assertJsonPath('data.bio', null);
    }

    public function test_a_turned_off_type_cannot_be_given_but_whoever_has_it_keeps_it(): void
    {
        $laura = $this->hiredWorker();
        $this->hairdresser()->forceFill(['active' => false])->save();
        $old = WorkerType::query()->forceCreate(['code' => 'old', 'name' => 'Antiguo', 'active' => false]);
        $this->fromFrontend()->actingAs($this->admin);

        $this->putJson(self::TEAM.'/'.$laura->id, ['name' => 'Laura', 'worker_type_id' => $old->id])
            ->assertUnprocessable()
            ->assertJsonPath('message', 'Ese tipo de trabajador no está disponible.');

        $this->putJson(self::TEAM.'/'.$laura->id, ['name' => 'Laura', 'worker_type_id' => $this->hairdresser()->id])
            ->assertOk()
            ->assertJsonPath('data.worker_type.code', 'hairdresser');
    }

    public function test_an_admin_has_no_type_and_a_name_is_required(): void
    {
        $other = User::factory()->admin()->create(['name' => 'Beto Admin']);
        $this->fromFrontend()->actingAs($this->admin);

        $this->putJson(self::TEAM.'/'.$other->id, ['name' => 'Beto', 'worker_type_id' => $this->hairdresser()->id])
            ->assertOk()
            ->assertJsonPath('data.worker_type', null);

        $this->putJson(self::TEAM.'/'.$other->id, ['name' => ''])->assertUnprocessable()->assertJsonValidationErrors('name');
    }

    public function test_only_admins_see_and_change_a_person(): void
    {
        $laura = $this->hiredWorker();

        foreach ([$laura, User::factory()->create()] as $user) {
            $this->fromFrontend()->actingAs($user)->getJson(self::TEAM.'/'.$laura->id)->assertForbidden();
            $this->actingAs($user)->putJson(self::TEAM.'/'.$laura->id, ['name' => 'Otra'])->assertForbidden();
        }
    }

    private function service(string $name): Service
    {
        return Service::query()->forceCreate([
            'name' => $name,
            'slug' => Str::slug($name),
            'reference' => 'SRV-'.Str::random(12),
            'price' => 35000,
            'duration_min' => 30,
            'active' => true,
        ]);
    }
}
