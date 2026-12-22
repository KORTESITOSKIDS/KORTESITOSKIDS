<?php

namespace Tests\Feature\Api\Workers;

use App\Models\User;
use App\Models\WorkerType;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WorkerTypeTest extends TestCase
{
    use RefreshDatabase;

    private const ENDPOINT = '/api/admin/workers/types';

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->admin()->create();
        $this->fromFrontend()->actingAs($this->admin);
    }

    public function test_admin_creates_a_type_with_a_code_made_from_its_name(): void
    {
        $this->postJson(self::ENDPOINT, ['name' => 'Manicurista de uñas'])
            ->assertCreated()
            ->assertJsonPath('message', 'Creamos el tipo Manicurista de uñas.')
            ->assertJsonPath('data.code', 'manicurista_de_unas')
            ->assertJsonPath('data.active', true)
            ->assertJsonPath('data.workers_count', 0);

        $this->assertDatabaseHas('worker_types', ['name' => 'Manicurista de uñas', 'updated_by' => $this->admin->id]);
    }

    public function test_a_name_already_in_use_is_rejected_whatever_its_capitals(): void
    {
        $this->postJson(self::ENDPOINT, ['name' => 'PELUQUERO'])
            ->assertUnprocessable()
            ->assertJsonPath('message', 'Ya existe un tipo con ese nombre.');

        $this->postJson(self::ENDPOINT, ['name' => ''])
            ->assertUnprocessable()
            ->assertJsonPath('message', 'Escribe el nombre del tipo.');
    }

    public function test_two_types_whose_names_make_the_same_code_get_different_codes(): void
    {
        $this->postJson(self::ENDPOINT, ['name' => 'Estilista'])->assertJsonPath('data.code', 'estilista');
        $this->putJson(self::ENDPOINT.'/'.$this->type('estilista')->id, ['name' => 'Estilista senior'])->assertOk();

        $this->postJson(self::ENDPOINT, ['name' => 'Estilista'])->assertJsonPath('data.code', 'estilista_2');
    }

    public function test_renaming_keeps_the_code_and_a_type_can_be_turned_off(): void
    {
        $type = $this->type('hairdresser');

        $this->putJson(self::ENDPOINT.'/'.$type->id, ['name' => 'Peluquera', 'active' => false])
            ->assertOk()
            ->assertJsonPath('message', 'Guardamos el tipo Peluquera.')
            ->assertJsonPath('data.code', 'hairdresser')
            ->assertJsonPath('data.active', false);

        $this->putJson(self::ENDPOINT.'/'.$type->id, ['name' => 'Peluquera'])->assertJsonPath('data.active', false);
    }

    public function test_a_type_nobody_has_is_deleted_but_one_in_use_is_not(): void
    {
        $barber = $this->type('barber');
        User::factory()->worker()->create()->worker()->forceCreate(['worker_type_id' => $barber->id]);

        $this->deleteJson(self::ENDPOINT.'/'.$barber->id)
            ->assertConflict()
            ->assertJsonPath('message', 'Alguien del equipo tiene este tipo. Apágalo para que no se pueda elegir.');

        $hairdresser = $this->type('hairdresser');
        $this->deleteJson(self::ENDPOINT.'/'.$hairdresser->id)
            ->assertOk()
            ->assertJsonPath('message', 'Borramos el tipo Peluquero.');

        $this->assertModelMissing($hairdresser);
        $this->assertModelExists($barber);
    }

    public function test_only_admins_change_types(): void
    {
        $id = $this->type('barber')->id;

        foreach ([User::factory()->worker()->create(), User::factory()->create()] as $user) {
            $this->actingAs($user)->postJson(self::ENDPOINT, ['name' => 'Otro'])->assertForbidden();
            $this->actingAs($user)->putJson(self::ENDPOINT.'/'.$id, ['name' => 'Otro'])->assertForbidden();
            $this->actingAs($user)->deleteJson(self::ENDPOINT.'/'.$id)->assertForbidden();
        }
    }

    private function type(string $code): WorkerType
    {
        return WorkerType::query()->where('code', $code)->firstOrFail();
    }
}
