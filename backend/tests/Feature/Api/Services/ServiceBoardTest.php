<?php

namespace Tests\Feature\Api\Services;

use App\Models\Category;
use App\Models\Service;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class ServiceBoardTest extends TestCase
{
    use RefreshDatabase;

    private const ENDPOINT = '/api/admin/services';

    public function test_the_board_includes_all_services_and_only_needs_the_editors_name_and_avatar(): void
    {
        $admin = User::factory()->admin()->create(['name' => 'Admin tablero']);
        $category = $this->category();
        foreach (range(1, 13) as $number) {
            $this->service([
                'name' => sprintf('Servicio %02d', $number),
                'category_id' => $number === 13 ? $category->id : null,
                'updated_by' => $number === 13 ? $admin->id : null,
                'active' => $number !== 13,
            ]);
        }

        $this->fromFrontend()->actingAs($admin)->getJson(self::ENDPOINT.'/board')
            ->assertOk()
            ->assertJsonCount(13, 'data')
            ->assertJsonPath('data.12.category_id', $category->id)
            ->assertJsonPath('data.12.active', false)
            ->assertJsonPath('data.12.updated_by_user', ['name' => 'Admin tablero', 'avatar' => null]);

        $this->getJson(self::ENDPOINT)->assertOk()->assertJsonCount(10, 'data');
    }

    public function test_an_admin_can_move_and_undo_without_changing_the_service_details(): void
    {
        $admin = User::factory()->admin()->create(['name' => 'Admin tablero']);
        $service = $this->service();
        $category = $this->category();
        $url = self::ENDPOINT.'/'.$service->id.'/category';
        $this->travel(1)->minutes();

        $moved = $this->fromFrontend()->actingAs($admin)->patchJson($url, [
            'category_id' => $category->id,
            'expected_category_id' => null,
            'expected_updated_at' => $service->updated_at->toJSON(),
        ])->assertOk()
            ->assertJsonPath('data.category_id', $category->id)
            ->assertJsonPath('data.updated_by', $admin->id)
            ->assertJsonPath('data.updated_by_user.name', $admin->name)
            ->assertJsonPath('data.reference', $service->reference)
            ->assertJsonPath('data.slug', $service->slug)
            ->assertJsonPath('data.price', $service->price);

        $this->assertDatabaseHas('services', ['id' => $service->id, 'category_id' => $category->id]);
        $this->travel(1)->minutes();
        $this->patchJson($url, [
            'category_id' => null,
            'expected_category_id' => $category->id,
            'expected_updated_at' => $moved->json('data.updated_at'),
        ])->assertOk()->assertJsonPath('data.category_id', null);

        $this->assertDatabaseHas('services', ['id' => $service->id, 'category_id' => null, 'updated_by' => $admin->id]);
    }

    public function test_a_stale_move_cannot_overwrite_a_newer_assignment(): void
    {
        $service = $this->service();
        $category = $this->category();
        $before = $service->updated_at->toJSON();
        $url = self::ENDPOINT.'/'.$service->id.'/category';
        $this->travel(1)->minutes();
        $service->update(['category_id' => $category->id]);

        $this->fromFrontend()->actingAs(User::factory()->admin()->create())->patchJson($url, [
            'category_id' => null,
            'expected_category_id' => null,
            'expected_updated_at' => $before,
        ])->assertConflict();

        $this->patchJson($url, [
            'category_id' => null,
            'expected_category_id' => $category->id,
            'expected_updated_at' => $before,
        ])->assertConflict();

        $this->assertDatabaseHas('services', ['id' => $service->id, 'category_id' => $category->id]);
    }

    public function test_the_board_and_moves_require_admin_and_moves_validate_the_destination(): void
    {
        $service = $this->service();
        $url = self::ENDPOINT.'/'.$service->id.'/category';
        $payload = ['expected_category_id' => null, 'expected_updated_at' => $service->updated_at->toJSON()];

        $this->fromFrontend()->getJson(self::ENDPOINT.'/board')->assertUnauthorized();
        $this->actingAs(User::factory()->worker()->create())->getJson(self::ENDPOINT.'/board')->assertForbidden();
        $this->patchJson($url, $payload + ['category_id' => null])->assertForbidden();

        $this->actingAs(User::factory()->admin()->create())->patchJson($url, $payload)
            ->assertUnprocessable()->assertJsonValidationErrors('category_id');
        $this->patchJson($url, $payload + ['category_id' => (string) Str::uuid7()])
            ->assertUnprocessable()->assertJsonValidationErrors('category_id');
    }

    private function service(array $attributes = []): Service
    {
        return Service::query()->forceCreate($attributes + [
            'name' => 'Corte infantil',
            'slug' => (string) Str::uuid7(),
            'reference' => 'SRV-'.Str::random(12),
            'description' => 'Corte de cabello para niños.',
            'price' => 35000,
            'duration_min' => 30,
            'active' => true,
        ])->refresh();
    }

    private function category(): Category
    {
        return Category::query()->forceCreate(['name' => 'Cortes de prueba', 'slug' => 'cortes-de-prueba', 'active' => true]);
    }
}
