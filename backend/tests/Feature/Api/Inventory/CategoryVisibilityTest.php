<?php

namespace Tests\Feature\Api\Inventory;

use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CategoryVisibilityTest extends TestCase
{
    use InventoryTestHelpers;
    use RefreshDatabase;

    private const CATEGORIES = '/api/admin/inventory/categories';

    private const HIDDEN = 'Esa categoría está oculta. Muéstrala para usarla.';

    public function test_products_can_move_into_and_out_of_a_hidden_category(): void
    {
        $this->actAsAdmin();
        $this->postJson(self::CATEGORIES, ['name' => 'Snacks'])->assertCreated()->assertJsonPath('data.active', true);
        $sku = $this->createProduct(['initial_stock' => 2]);
        $snack = $this->createProduct(['name' => 'Papitas', 'category' => 'snacks']);

        $this->putJson(self::CATEGORIES.'/bebidas', ['name' => 'Bebidas', 'active' => false])->assertOk()->assertJsonPath('data.active', false);
        $this->putJson(self::CATEGORIES.'/bebidas', ['name' => 'Refrescos'])->assertJsonPath('data.active', false);

        $this->editProduct($sku, ['name' => 'Gaseosa grande'])->assertOk();
        $this->postJson('/api/admin/inventory/products', $this->productPayload(['name' => 'Agua', 'category' => 'bebidas']))
            ->assertJsonValidationErrors(['category' => self::HIDDEN]);

        $seen = $this->getJson("/api/admin/inventory/products/{$sku}")->json('data');
        $this->patchJson("/api/admin/inventory/products/{$sku}/category", ['category' => 'snacks', 'expected_category' => 'bebidas', 'expected_version' => $seen['version']])->assertOk();
        $seen = $this->getJson("/api/admin/inventory/products/{$sku}")->json('data');
        $this->patchJson("/api/admin/inventory/products/{$sku}/category", ['category' => 'bebidas', 'expected_category' => 'snacks', 'expected_version' => $seen['version']])
            ->assertOk()
            ->assertJsonPath('data.category.slug', 'bebidas')
            ->assertJsonPath('data.stock', 2);
        $category = collect($this->getJson(self::CATEGORIES)->assertOk()->json('data'))->firstWhere('slug', 'bebidas');
        $this->assertFalse($category['active']);
        $this->deleteJson(self::CATEGORIES.'/snacks', ['move_to' => 'bebidas'])->assertJsonValidationErrors(['move_to' => self::HIDDEN]);

        $this->putJson(self::CATEGORIES.'/bebidas', ['name' => 'Refrescos', 'active' => true])->assertJsonPath('data.active', true);
        $this->deleteJson(self::CATEGORIES.'/snacks', ['move_to' => 'bebidas'])->assertOk();
        $this->getJson("/api/admin/inventory/products/{$snack}")->assertJsonPath('data.category.slug', 'bebidas');
    }

    public function test_products_show_their_sku_and_movements_are_found_by_their_serial(): void
    {
        $this->actAsAdmin();
        $sku = $this->createProduct(['initial_stock' => 5]);
        $other = $this->createProduct(['name' => 'Papitas', 'initial_stock' => 5]);
        $product = $this->getJson("/api/admin/inventory/products/{$sku}")->assertJsonPath('data.sku', $sku)->assertJsonMissingPath('data.serial')->json('data');
        $this->assertNotNull($product['created_at']);

        $sale = $this->move($sku, ['type' => 'sale', 'quantity' => 1])->json('data.movement.id');

        $this->getJson('/api/admin/inventory/movements?movement_id='.strtoupper($sale))->assertJsonPath('meta.total', 1)->assertJsonPath('data.0.id', $sale);
        $this->getJson('/api/admin/inventory/movements?movement_id='.Product::query()->where('sku', $sku)->value('id'))->assertJsonPath('meta.total', 0);
        $this->getJson("/api/admin/inventory/products/{$other}/movements?movement_id={$sale}")->assertJsonPath('meta.total', 0);
        $this->getJson('/api/admin/inventory/movements?movement_id=abc')->assertJsonValidationErrors(['movement_id' => 'Escribe un serial completo y válido.']);
    }
}
