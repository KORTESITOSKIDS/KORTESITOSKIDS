<?php

namespace Tests\Feature\Api\Inventory;

use App\Models\ProductCategory;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProductCategoryTest extends TestCase
{
    use InventoryTestHelpers;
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

    public function test_an_empty_category_is_deleted_and_its_name_can_be_used_again(): void
    {
        $this->actAsAdmin();

        $this->deleteJson(self::ENDPOINT.'/bebidas')->assertOk()->assertJsonPath('message', 'Categoría eliminada.');
        $this->assertDatabaseMissing('product_categories', ['slug' => 'bebidas']);
        $this->deleteJson(self::ENDPOINT.'/bebidas')->assertNotFound();
        $this->postJson(self::ENDPOINT, ['name' => 'Bebidas'])->assertCreated()->assertJsonPath('data.slug', 'bebidas');
    }

    public function test_a_category_with_products_hands_them_over_before_it_is_deleted(): void
    {
        $this->actAsAdmin();
        $this->postJson(self::ENDPOINT, ['name' => 'Refrescos'])->assertCreated();
        $active = $this->createProduct(['initial_stock' => 2]);
        $retired = $this->createProduct(['name' => 'Jugo', 'active' => false]);

        foreach ([[], ['move_to' => 'bebidas'], ['move_to' => 'no-existe']] as $body) {
            $this->deleteJson(self::ENDPOINT.'/bebidas', $body)
                ->assertUnprocessable()
                ->assertJsonValidationErrors(['move_to' => 'Elige a qué categoría pasar sus productos.']);
        }
        $this->assertDatabaseHas('product_categories', ['slug' => 'bebidas']);

        $this->deleteJson(self::ENDPOINT.'/bebidas', ['move_to' => 'refrescos'])->assertOk();
        foreach ([$active, $retired] as $sku) {
            $this->getJson('/api/admin/inventory/products/'.$sku)->assertJsonPath('data.category.slug', 'refrescos');
        }
        $this->getJson("/api/admin/inventory/products/{$active}/movements")->assertJsonPath('data.0.snapshot.category.name', 'Bebidas');
        $this->getJson(self::ENDPOINT)->assertJsonCount(1, 'data')->assertJsonPath('data.0.products_count', 2);
    }

    public function test_only_the_admin_can_use_the_inventory(): void
    {
        $this->getJson(self::ENDPOINT)->assertUnauthorized();

        $this->fromFrontend()->actingAs(User::factory()->worker()->create());
        $this->getJson(self::ENDPOINT)->assertForbidden();
        $this->postJson(self::ENDPOINT, ['name' => 'Bebidas'])->assertForbidden();
        $category = ProductCategory::query()->forceCreate(['name' => 'Bebidas', 'slug' => 'bebidas']);
        $this->deleteJson(self::ENDPOINT.'/bebidas')->assertForbidden();
        $this->assertModelExists($category);
        $this->getJson('/api/admin/inventory/products')->assertForbidden();
        $this->getJson('/api/admin/inventory/report?month=2026-12')->assertForbidden();
    }

    public function test_wrong_category_data_is_explained_in_spanish(): void
    {
        $this->actAsAdmin();

        $this->postJson(self::ENDPOINT, ['name' => ['Snacks']])
            ->assertJsonValidationErrors(['name' => 'Escribe el nombre de la categoría.']);
        $this->putJson(self::ENDPOINT.'/bebidas', ['name' => 'Bebidas', 'active' => 'tal vez'])
            ->assertJsonValidationErrors(['active' => 'Elige si la categoría está visible u oculta.']);
        $this->deleteJson(self::ENDPOINT.'/bebidas', ['move_to' => ['snacks']])
            ->assertJsonValidationErrors(['move_to' => 'Elige a qué categoría pasan los productos.']);
    }
}
