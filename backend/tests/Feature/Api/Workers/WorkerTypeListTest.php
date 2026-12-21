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

    public function test_admin_sees_the_types_that_can_be_chosen_sorted_by_name(): void
    {
        WorkerType::query()->forceCreate(['code' => 'manicurist', 'name' => 'Manicurista']);
        WorkerType::query()->forceCreate(['code' => 'old', 'name' => 'Antiguo', 'active' => false]);

        $this->fromFrontend()->actingAs(User::factory()->admin()->create())->getJson(self::ENDPOINT)
            ->assertOk()
            ->assertJsonCount(3, 'data')
            ->assertJsonPath('data.*.name', ['Barbero', 'Manicurista', 'Peluquero'])
            ->assertJsonPath('data.0.code', 'barber')
            ->assertJsonStructure(['data' => [['id', 'code', 'name']]]);
    }

    public function test_only_admins_see_the_types(): void
    {
        $this->fromFrontend()->getJson(self::ENDPOINT)->assertUnauthorized();

        foreach ([User::factory()->worker()->create(), User::factory()->create()] as $user) {
            $this->actingAs($user)->getJson(self::ENDPOINT)->assertForbidden();
        }
    }
}
