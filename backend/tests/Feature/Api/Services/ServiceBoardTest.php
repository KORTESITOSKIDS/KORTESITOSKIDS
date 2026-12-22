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
            ->assertJsonPath('data.12.version', 1)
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
        $this->getJson('/api/services')->assertOk()->assertJsonPath('data.0.category_slug', null);

        $moved = $this->fromFrontend()->actingAs($admin)->patchJson($url, [
            'category_id' => $category->id,
            'expected_category_id' => null,
            'expected_version' => $service->version,
        ])->assertOk()
            ->assertJsonPath('data.category_id', $category->id)
            ->assertJsonPath('data.version', 2)
            ->assertJsonPath('data.updated_by', $admin->id)
            ->assertJsonPath('data.updated_by_user.name', $admin->name)
            ->assertJsonPath('data.reference', $service->reference)
            ->assertJsonPath('data.slug', $service->slug)
            ->assertJsonPath('data.price', $service->price);

        $this->assertDatabaseHas('services', ['id' => $service->id, 'category_id' => $category->id]);
        $this->travel(1)->minutes();
        $this->getJson('/api/services')->assertOk()->assertJsonPath('data.0.category_slug', $category->slug);
        $this->patchJson($url, [
            'category_id' => null,
            'expected_category_id' => $category->id,
            'expected_version' => $moved->json('data.version'),
        ])->assertOk()->assertJsonPath('data.category_id', null)->assertJsonPath('data.version', 3);
        $this->getJson('/api/services')->assertOk()->assertJsonPath('data.0.category_slug', null);

        $this->assertDatabaseHas('services', ['id' => $service->id, 'category_id' => null, 'updated_by' => $admin->id]);
    }

    public function test_a_stale_undo_cannot_overwrite_newer_moves_in_the_same_second(): void
    {
        $service = $this->service();
        $category = $this->category();
        $other = Category::query()->forceCreate(['name' => 'Otra categoría', 'slug' => 'otra-categoria', 'active' => true]);
        $firstAdmin = User::factory()->admin()->create();
        $secondAdmin = User::factory()->admin()->create();
        $url = self::ENDPOINT.'/'.$service->id.'/category';
        $this->travelTo(now()->startOfSecond());

        $first = $this->fromFrontend()->actingAs($firstAdmin)->patchJson($url, [
            'category_id' => $category->id,
            'expected_category_id' => null,
            'expected_version' => 1,
        ])->assertOk()->assertJsonPath('data.version', 2);

        $this->actingAs($secondAdmin)->patchJson($url, [
            'category_id' => $other->id,
            'expected_category_id' => $category->id,
            'expected_version' => 2,
        ])->assertOk()->assertJsonPath('data.version', 3);

        $latest = $this->patchJson($url, [
            'category_id' => $category->id,
            'expected_category_id' => $other->id,
            'expected_version' => 3,
        ])->assertOk()->assertJsonPath('data.version', 4);

        $this->assertSame($first->json('data.updated_at'), $latest->json('data.updated_at'));
        $this->actingAs($firstAdmin)->patchJson($url, [
            'category_id' => null,
            'expected_category_id' => $category->id,
            'expected_version' => $first->json('data.version'),
        ])->assertConflict();

        $this->assertDatabaseHas('services', [
            'id' => $service->id, 'category_id' => $category->id, 'version' => 4, 'updated_by' => $secondAdmin->id,
        ]);

        $this->actingAs($secondAdmin)->patchJson($url, [
            'category_id' => $other->id,
            'expected_category_id' => $category->id,
            'expected_version' => $latest->json('data.version'),
        ])->assertOk()->assertJsonPath('data.category_id', $other->id)->assertJsonPath('data.version', 5);
    }

    public function test_an_edit_invalidates_an_earlier_undo_and_a_no_op_does_not_increment_the_version(): void
    {
        $category = $this->category();
        $service = $this->service(['category_id' => $category->id]);
        $this->fromFrontend()->actingAs(User::factory()->admin()->create());
        $url = self::ENDPOINT.'/'.$service->id;
        $this->patchJson($url.'/category', [
            'category_id' => $category->id, 'expected_category_id' => $category->id, 'expected_version' => 1,
        ])->assertOk()->assertJsonPath('data.version', 1);
        $payload = [
            'name' => $service->name, 'description' => $service->description, 'price' => $service->price,
            'duration_min' => $service->duration_min, 'active' => $service->active,
        ];
        $this->putJson($url, $payload)->assertOk()->assertJsonPath('data.version', 1);
        $this->putJson($url, array_replace($payload, ['price' => 40000]))
            ->assertOk()->assertJsonPath('data.version', 2);
        $this->patchJson($url.'/category', [
            'category_id' => null, 'expected_category_id' => $category->id, 'expected_version' => 1,
        ])->assertConflict();

        $this->assertDatabaseHas('services', ['id' => $service->id, 'category_id' => $category->id, 'price' => 40000, 'version' => 2]);
    }

    public function test_removing_a_category_increments_the_versions_of_its_services(): void
    {
        $category = $this->category();
        $assigned = $this->service(['category_id' => $category->id]);
        $unassigned = $this->service();
        $this->fromFrontend()->actingAs(User::factory()->admin()->create())
            ->deleteJson('/api/admin/categories/'.$category->id)->assertOk();

        $this->assertDatabaseHas('services', ['id' => $assigned->id, 'category_id' => null, 'version' => 2]);
        $this->assertDatabaseHas('services', ['id' => $unassigned->id, 'category_id' => null, 'version' => 1]);
        $this->getJson(self::ENDPOINT.'/board')->assertOk()->assertJsonFragment([
            'id' => $assigned->id, 'category_id' => null, 'version' => 2,
        ]);
    }

    public function test_the_board_and_moves_require_admin_and_moves_validate_the_destination(): void
    {
        $service = $this->service();
        $url = self::ENDPOINT.'/'.$service->id.'/category';
        $payload = ['expected_category_id' => null, 'expected_version' => $service->version];

        $this->fromFrontend()->getJson(self::ENDPOINT.'/board')->assertUnauthorized();
        $this->actingAs(User::factory()->worker()->create())->getJson(self::ENDPOINT.'/board')->assertForbidden();
        $this->patchJson($url, $payload + ['category_id' => null])->assertForbidden();

        $this->actingAs(User::factory()->admin()->create())->patchJson($url, $payload)
            ->assertUnprocessable()->assertJsonValidationErrors('category_id');
        $this->patchJson($url, $payload + ['category_id' => (string) Str::uuid7()])
            ->assertUnprocessable()->assertJsonValidationErrors('category_id');
        $this->patchJson($url, ['category_id' => null, 'expected_category_id' => null])
            ->assertUnprocessable()->assertJsonValidationErrors('expected_version');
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
