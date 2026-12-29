<?php

namespace Tests\Feature\Api\Inventory;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class MoveProductTest extends TestCase
{
    use InventoryTestHelpers;
    use RefreshDatabase;

    private function moveTo(string $sku, ?string $category, array $seen): TestResponse
    {
        return $this->patchJson("/api/admin/inventory/products/{$sku}/category", [
            'category' => $category,
            'expected_category' => $seen['category']['slug'] ?? null,
            'expected_version' => $seen['version'],
        ]);
    }

    public function test_a_product_moves_to_another_category_and_its_past_sales_stay(): void
    {
        Carbon::setTestNow('2026-12-20 15:00:00');
        $this->actAsAdmin();
        $this->postJson('/api/admin/inventory/categories', ['name' => 'Snacks'])->assertCreated();
        $sku = $this->createProduct(['initial_stock' => 5]);
        $this->move($sku, ['type' => 'sale', 'quantity' => 2]);
        $seen = $this->getJson("/api/admin/inventory/products/{$sku}")->json('data');

        $this->moveTo($sku, 'snacks', $seen)
            ->assertOk()
            ->assertJsonPath('message', 'Producto movido a Snacks.')
            ->assertJsonPath('data.category', ['slug' => 'snacks', 'name' => 'Snacks'])
            ->assertJsonPath('data.stock', 3);

        $this->getJson('/api/admin/inventory/categories')
            ->assertJsonPath('data.0.slug', 'bebidas')->assertJsonPath('data.0.products_count', 0)
            ->assertJsonPath('data.1.slug', 'snacks')->assertJsonPath('data.1.products_count', 1);
        $this->getJson('/api/admin/inventory/report?month=2026-12')
            ->assertJsonPath('data.categories.0.slug', 'bebidas')
            ->assertJsonPath('data.categories.0.units', 2);
    }

    public function test_a_product_can_leave_and_rejoin_a_category_without_losing_stock(): void
    {
        $this->actAsAdmin();
        $sku = $this->createProduct(['initial_stock' => 5]);
        $url = "/api/admin/inventory/products/{$sku}";
        $seen = $this->getJson($url)->assertOk()->json('data');

        $this->moveTo($sku, null, $seen)
            ->assertOk()
            ->assertJsonStructure(['data' => ['category']])
            ->assertJsonPath('data.category', null)
            ->assertJsonPath('data.stock', 5);
        $this->assertDatabaseHas('products', ['sku' => $sku, 'product_category_id' => null]);

        $this->patchJson($url.'/category', ['category' => 'bebidas', 'expected_version' => $seen['version']])
            ->assertJsonValidationErrors(['expected_category']);
        $this->moveTo($sku, 'bebidas', $seen)->assertConflict();

        $updated = $this->editProduct($sku, ['name' => 'Gaseosa grande', 'category' => null])
            ->assertOk()
            ->assertJsonPath('data.name', 'Gaseosa grande')
            ->assertJsonPath('data.category', null)
            ->json('data');

        $this->moveTo($sku, 'bebidas', $updated)
            ->assertOk()
            ->assertJsonPath('data.category.slug', 'bebidas')
            ->assertJsonPath('data.stock', 5);

        $this->postJson('/api/admin/inventory/products', $this->productPayload(['name' => 'Agua', 'category' => null]))
            ->assertJsonValidationErrors(['category']);
    }

    public function test_a_change_made_meanwhile_is_not_overwritten(): void
    {
        Carbon::setTestNow('2026-12-20 15:00:00');
        $this->actAsAdmin();
        $this->postJson('/api/admin/inventory/categories', ['name' => 'Snacks'])->assertCreated();
        $this->postJson('/api/admin/inventory/categories', ['name' => 'Dulces'])->assertCreated();
        $sku = $this->createProduct();
        $seen = $this->getJson("/api/admin/inventory/products/{$sku}")->json('data');

        Carbon::setTestNow('2026-12-20 15:01:00');
        $this->moveTo($sku, 'snacks', $seen)->assertOk();
        $this->moveTo($sku, 'dulces', $seen)
            ->assertStatus(409)
            ->assertJsonPath('message', 'El producto cambió mientras lo movías. Revisa su categoría e inténtalo de nuevo.');

        $this->getJson("/api/admin/inventory/products/{$sku}")->assertJsonPath('data.category.slug', 'snacks');
    }

    public function test_a_sale_made_meanwhile_does_not_block_the_move(): void
    {
        Carbon::setTestNow('2026-12-20 15:00:00');
        $this->actAsAdmin();
        $this->postJson('/api/admin/inventory/categories', ['name' => 'Snacks'])->assertCreated();
        $sku = $this->createProduct(['initial_stock' => 5]);
        $seen = $this->getJson("/api/admin/inventory/products/{$sku}")->json('data');

        Carbon::setTestNow('2026-12-20 15:01:00');
        $this->move($sku, ['type' => 'sale', 'quantity' => 1])->assertCreated();

        $this->moveTo($sku, 'snacks', $seen)
            ->assertOk()
            ->assertJsonPath('data.category.slug', 'snacks')
            ->assertJsonPath('data.stock', 4)
            ->assertJsonPath('data.version', 2);
    }

    public function test_the_destination_must_exist_and_only_the_admin_moves(): void
    {
        $this->actAsAdmin();
        $sku = $this->createProduct();
        $seen = $this->getJson("/api/admin/inventory/products/{$sku}")->json('data');

        $this->moveTo($sku, 'no-existe', $seen)->assertJsonValidationErrors(['category' => 'La categoría de destino ya no existe.']);
        $this->patchJson("/api/admin/inventory/products/{$sku}/category", [])->assertJsonValidationErrors(['category', 'expected_category', 'expected_version']);
        $this->patchJson("/api/admin/inventory/products/{$sku}/category", ['category' => ['snacks'], 'expected_category' => ['bebidas'], 'expected_version' => $seen['version']])
            ->assertJsonValidationErrors(['category' => 'Elige una categoría de destino válida.', 'expected_category' => 'Vuelve a cargar la categoría actual del producto.']);

        $this->actingAs(User::factory()->worker()->create());
        $this->moveTo($sku, 'bebidas', $seen)->assertForbidden();
    }
}
