<?php

namespace Tests\Feature\Api\Workers;

use App\Models\User;
use App\Models\WorkerType;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WorkerTypeListTest extends TestCase
{
    use RefreshDatabase;

    private const ENDPOINT = '/api/admin/workers/types';

    public function test_admin_sees_every_type_with_how_many_people_have_it(): void
    {
        WorkerType::query()->forceCreate(['code' => 'manicurist', 'name' => 'Manicurista']);
        WorkerType::query()->forceCreate(['code' => 'old', 'name' => 'Antiguo', 'active' => false]);
        User::factory()->worker()->create()->worker()->forceCreate([
            'worker_type_id' => WorkerType::query()->where('code', 'barber')->value('id'),
        ]);

        $this->fromFrontend()->actingAs(User::factory()->admin()->create())->getJson(self::ENDPOINT)
            ->assertOk()
            ->assertJsonCount(4, 'data')
            ->assertJsonPath('data.*.name', ['Antiguo', 'Barbero', 'Manicurista', 'Peluquero'])
            ->assertJsonPath('data.*.active', [false, true, true, true])
            ->assertJsonPath('data.*.workers_count', [0, 1, 0, 0])
            ->assertJsonPath('data.1.code', 'barber')
            ->assertJsonStructure(['data' => [['id', 'code', 'name', 'active', 'workers_count']]]);
    }

    public function test_only_admins_see_the_types(): void
    {
        $this->fromFrontend()->getJson(self::ENDPOINT)->assertUnauthorized();

        foreach ([User::factory()->worker()->create(), User::factory()->create()] as $user) {
            $this->actingAs($user)->getJson(self::ENDPOINT)->assertForbidden();
        }
    }
}
