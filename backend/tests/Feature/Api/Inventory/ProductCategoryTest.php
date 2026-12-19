<?php

namespace Tests\Feature\Api\Inventory;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProductCategoryTest extends TestCase
{
    use RefreshDatabase;

    private const ENDPOINT = '/api/admin/inventory/categories';

    public function test_admin_creates_and_renames_a_category_identified_by_its_slug(): void
    {
        $admin = User::factory()->admin()->create();

        $this->fromFrontend()->actingAs($admin)->postJson(self::ENDPOINT, ['name' => 'Cuidado del cabello'])
            ->assertCreated()
            ->assertJsonPath('data.slug', 'cuidado-del-cabello')
            ->assertJsonPath('data.products_count', 0)
            ->assertJsonPath('data.updated_by', $admin->name)
            ->assertJsonMissingPath('data.id');

        $this->putJson(self::ENDPOINT.'/cuidado-del-cabello', ['name' => 'Cabello'])
            ->assertOk()
            ->assertJsonPath('data.name', 'Cabello')
            ->assertJsonPath('data.slug', 'cuidado-del-cabello');

        $this->assertDatabaseHas('product_categories', ['slug' => 'cuidado-del-cabello', 'created_by' => $admin->id]);
        $this->getJson(self::ENDPOINT)->assertOk()->assertJsonCount(1, 'data')->assertJsonMissingPath('data.0.id');
    }

    public function test_names_are_unique_ignoring_case_and_slugs_never_repeat(): void
    {
        $this->fromFrontend()->actingAs(User::factory()->admin()->create());
        $this->postJson(self::ENDPOINT, ['name' => 'Bebidas'])->assertCreated();

        $this->postJson(self::ENDPOINT, ['name' => 'BEBIDAS'])
            ->assertUnprocessable()
            ->assertJsonPath('message', 'Ya existe una categoría de inventario con ese nombre.');

        $this->putJson(self::ENDPOINT.'/bebidas', ['name' => 'Gaseosas'])->assertOk();
        $second = $this->postJson(self::ENDPOINT, ['name' => 'Bebidas'])->assertCreated();
        $this->assertMatchesRegularExpression('/^bebidas-[a-z0-9]{6}$/', $second->json('data.slug'));
    }

    public function test_only_the_admin_can_use_the_inventory(): void
    {
        $this->getJson(self::ENDPOINT)->assertUnauthorized();

        $this->fromFrontend()->actingAs(User::factory()->worker()->create());
        $this->getJson(self::ENDPOINT)->assertForbidden();
        $this->postJson(self::ENDPOINT, ['name' => 'Bebidas'])->assertForbidden();
        $this->getJson('/api/admin/inventory/products')->assertForbidden();
        $this->getJson('/api/admin/inventory/report?month=2026-12')->assertForbidden();
    }
}
