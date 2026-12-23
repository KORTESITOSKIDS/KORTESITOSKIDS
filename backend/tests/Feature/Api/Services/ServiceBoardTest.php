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
        foreach (range(1, 17) as $number) {
            $this->service([
                'name' => sprintf('Servicio %02d', $number),
                'category_id' => $number === 17 ? $category->id : null,
                'updated_by' => $number === 17 ? $admin->id : null,
                'active' => $number !== 17,
            ]);
        }

        $this->fromFrontend()->actingAs($admin)->getJson(self::ENDPOINT.'/board')
            ->assertOk()
            ->assertJsonCount(17, 'data')
            ->assertJsonPath('data.16.category_slug', $category->slug)
            ->assertJsonMissingPath('data.16.id')
            ->assertJsonPath('data.16.active', false)
            ->assertJsonPath('data.16.version', 1)
            ->assertJsonPath('data.16.updated_by_user', ['name' => 'Admin tablero', 'avatar' => null]);

        $this->getJson(self::ENDPOINT)->assertOk()->assertJsonCount(10, 'data');
    }

    public function test_an_admin_can_move_and_undo_without_changing_the_service_details(): void
    {
        $admin = User::factory()->admin()->create(['name' => 'Admin tablero']);
        $service = $this->service();
        $category = $this->category();
        $url = self::ENDPOINT.'/category/'.$service->reference;
        $this->travel(1)->minutes();
        $this->getJson('/api/services')->assertOk()->assertJsonPath('data.0.category_slug', null);

        $moved = $this->fromFrontend()->actingAs($admin)->patchJson($url, [
            'category_slug' => $category->slug,
            'expected_category_slug' => null,
            'expected_version' => $service->version,
        ])->assertOk()
            ->assertJsonPath('data.category_slug', $category->slug)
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
            'category_slug' => null,
            'expected_category_slug' => $category->slug,
            'expected_version' => $moved->json('data.version'),
        ])->assertOk()->assertJsonPath('data.category_slug', null)->assertJsonPath('data.version', 3);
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
        $url = self::ENDPOINT.'/category/'.$service->reference;
        $this->travelTo(now()->startOfSecond());

        $first = $this->fromFrontend()->actingAs($firstAdmin)->patchJson($url, [
            'category_slug' => $category->slug,
            'expected_category_slug' => null,
            'expected_version' => 1,
        ])->assertOk()->assertJsonPath('data.version', 2);

        $this->actingAs($secondAdmin)->patchJson($url, [
            'category_slug' => $other->slug,
            'expected_category_slug' => $category->slug,
            'expected_version' => 2,
        ])->assertOk()->assertJsonPath('data.version', 3);

        $latest = $this->patchJson($url, [
            'category_slug' => $category->slug,
            'expected_category_slug' => $other->slug,
            'expected_version' => 3,
        ])->assertOk()->assertJsonPath('data.version', 4);

        $this->assertSame($first->json('data.updated_at'), $latest->json('data.updated_at'));
        $this->actingAs($firstAdmin)->patchJson($url, [
            'category_slug' => null,
            'expected_category_slug' => $category->slug,
            'expected_version' => $first->json('data.version'),
        ])->assertConflict();

        $this->assertDatabaseHas('services', [
            'id' => $service->id, 'category_id' => $category->id, 'version' => 4, 'updated_by' => $secondAdmin->id,
        ]);

        $this->actingAs($secondAdmin)->patchJson($url, [
            'category_slug' => $other->slug,
            'expected_category_slug' => $category->slug,
            'expected_version' => $latest->json('data.version'),
        ])->assertOk()->assertJsonPath('data.category_slug', $other->slug)->assertJsonPath('data.version', 5);
    }

    public function test_an_edit_invalidates_an_earlier_undo_and_a_no_op_does_not_increment_the_version(): void
    {
        $category = $this->category();
        $service = $this->service(['category_id' => $category->id]);
        $this->fromFrontend()->actingAs(User::factory()->admin()->create());
        $url = self::ENDPOINT.'/'.$service->reference;
        $moveUrl = self::ENDPOINT.'/category/'.$service->reference;
        $this->patchJson($moveUrl, [
            'category_slug' => $category->slug, 'expected_category_slug' => $category->slug, 'expected_version' => 1,
        ])->assertOk()->assertJsonPath('data.version', 1);
        $payload = [
            'name' => $service->name, 'description' => $service->description, 'price' => $service->price,
            'duration_min' => $service->duration_min, 'active' => $service->active, 'expected_version' => 1,
        ];
        $this->putJson($url, $payload)->assertOk()->assertJsonPath('data.version', 1);
        $this->putJson($url, array_replace($payload, ['price' => 40000]))
            ->assertOk()->assertJsonPath('data.version', 2);
        $this->patchJson($moveUrl, [
            'category_slug' => null, 'expected_category_slug' => $category->slug, 'expected_version' => 1,
        ])->assertConflict();

        $this->assertDatabaseHas('services', ['id' => $service->id, 'category_id' => $category->id, 'price' => 40000, 'version' => 2]);
    }

    public function test_a_move_from_a_renamed_category_is_rejected_as_stale(): void
    {
        $category = $this->category();
        $service = $this->service(['category_id' => $category->id]);
        $other = Category::query()->forceCreate(['name' => 'Otra categoría', 'slug' => 'otra-categoria', 'active' => true]);
        $this->fromFrontend()->actingAs(User::factory()->admin()->create());
        $this->putJson('/api/admin/categories/'.$category->slug, ['name' => 'Cortes nuevos', 'active' => true])
            ->assertOk()->assertJsonPath('data.slug', 'cortes-nuevos');

        $url = self::ENDPOINT.'/category/'.$service->reference;
        $this->patchJson($url, [
            'category_slug' => $other->slug, 'expected_category_slug' => $category->slug, 'expected_version' => 1,
        ])->assertConflict();
        $this->patchJson($url, [
            'category_slug' => $other->slug, 'expected_category_slug' => 'cortes-nuevos', 'expected_version' => 1,
        ])->assertOk()->assertJsonPath('data.category_slug', 'otra-categoria');
    }

    public function test_removing_a_category_increments_the_versions_of_its_services(): void
    {
        $category = $this->category();
        $assigned = $this->service(['category_id' => $category->id]);
        $unassigned = $this->service();
        $this->fromFrontend()->actingAs(User::factory()->admin()->create())
            ->deleteJson('/api/admin/categories/'.$category->slug)->assertOk();

        $this->assertDatabaseHas('services', ['id' => $assigned->id, 'category_id' => null, 'version' => 2]);
        $this->assertDatabaseHas('services', ['id' => $unassigned->id, 'category_id' => null, 'version' => 1]);
        $this->getJson(self::ENDPOINT.'/board')->assertOk()->assertJsonFragment([
            'reference' => $assigned->reference, 'category_slug' => null, 'version' => 2,
        ]);
    }

    public function test_the_board_and_moves_require_admin_and_moves_validate_the_destination(): void
    {
        $service = $this->service();
        $url = self::ENDPOINT.'/category/'.$service->reference;
        $payload = ['expected_category_slug' => null, 'expected_version' => $service->version];

        $this->fromFrontend()->getJson(self::ENDPOINT.'/board')->assertUnauthorized();
        $this->actingAs(User::factory()->worker()->create())->getJson(self::ENDPOINT.'/board')->assertForbidden();
        $this->patchJson($url, $payload + ['category_slug' => null])->assertForbidden();

        $this->actingAs(User::factory()->admin()->create())->patchJson($url, $payload)
            ->assertUnprocessable()->assertJsonValidationErrors('category_slug');
        $this->patchJson($url, $payload + ['category_slug' => 'no-existe'])
            ->assertUnprocessable()->assertJsonValidationErrors('category_slug');
        $this->patchJson(self::ENDPOINT.'/category/'.$service->id, $payload + ['category_slug' => null])->assertNotFound();
        $this->patchJson($url, ['category_slug' => null, 'expected_category_slug' => null])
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
