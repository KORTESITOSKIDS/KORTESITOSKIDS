<?php

namespace Tests\Feature\Api\Inventory;

use App\Models\InventoryMovement;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class CategoryStatsTest extends TestCase
{
    use InventoryTestHelpers;
    use RefreshDatabase;

    private const REPORT = '/api/admin/inventory/report?month=2026-12';

    public function test_each_movement_keeps_the_category_of_its_day_and_its_previous_stock(): void
    {
        Carbon::setTestNow('2026-12-20 15:00:00');
        $this->actAsAdmin();
        $this->postJson('/api/admin/inventory/categories', ['name' => 'Snacks'])->assertCreated();
        $sku = $this->createProduct(['initial_stock' => 12]);

        $sale = $this->move($sku, ['type' => 'sale', 'quantity' => 2])
            ->assertJsonPath('data.movement.stock_before', 12)
            ->assertJsonPath('data.movement.stock_after', 10)
            ->json('data.movement.id');

        $this->putJson('/api/admin/inventory/products/'.$sku, $this->productPayload(['category' => 'snacks']))->assertOk();
        $this->move($sku, ['type' => 'sale', 'quantity' => 1]);
        $this->postJson("/api/admin/inventory/movements/{$sale}/reversal", ['reason' => 'Error'])->assertCreated();

        $bebidas = InventoryMovement::query()->whereKey($sale)->value('product_category_id');
        $this->assertSame(2, InventoryMovement::query()->where('product_category_id', $bebidas)->where('type', 'sale')->count());
        $this->getJson(self::REPORT)->assertJsonPath('data.categories', [
            ['slug' => 'snacks', 'name' => 'Snacks', 'category_deleted' => false, 'units' => 1, 'total' => 4000, 'cost' => 2500, 'profit' => 1500],
        ]);
    }

    public function test_sales_follow_a_renamed_category_and_survive_a_deleted_one(): void
    {
        Carbon::setTestNow('2026-12-20 15:00:00');
        $this->actAsAdmin();
        $this->postJson('/api/admin/inventory/categories', ['name' => 'Snacks'])->assertCreated();
        $soda = $this->createProduct(['initial_stock' => 10]);
        $chips = $this->createProduct(['name' => 'Papitas', 'category' => 'snacks', 'purchase_price' => 1000, 'sale_price' => 3000, 'initial_stock' => 10]);
        $this->move($soda, ['type' => 'sale', 'quantity' => 3]);
        $this->move($chips, ['type' => 'sale', 'quantity' => 2]);

        $this->putJson('/api/admin/inventory/categories/bebidas', ['name' => 'Refrescos'])->assertOk();
        $this->deleteJson('/api/admin/inventory/categories/snacks', ['move_to' => 'bebidas'])->assertOk();

        $this->getJson(self::REPORT)->assertJsonPath('data.categories', [
            ['slug' => 'bebidas', 'name' => 'Refrescos', 'category_deleted' => false, 'units' => 3, 'total' => 12000, 'cost' => 7500, 'profit' => 4500],
            ['slug' => null, 'name' => 'Snacks', 'category_deleted' => true, 'units' => 2, 'total' => 6000, 'cost' => 2000, 'profit' => 4000],
        ]);
    }

    public function test_sales_without_a_category_are_separate_from_sales_in_a_deleted_category(): void
    {
        Carbon::setTestNow('2026-12-20 15:00:00');
        $this->actAsAdmin();
        $sku = $this->createProduct(['initial_stock' => 10]);

        $this->move($sku, ['type' => 'sale', 'quantity' => 1])->assertCreated();
        $product = $this->getJson("/api/admin/inventory/products/{$sku}")->assertOk()->json('data');
        $this->patchJson("/api/admin/inventory/products/{$sku}/category", [
            'category' => null,
            'expected_category' => 'bebidas',
            'expected_updated_at' => $product['updated_at'],
        ])->assertOk();
        $this->move($sku, ['type' => 'sale', 'quantity' => 2])->assertCreated();

        $this->getJson(self::REPORT)->assertJsonPath('data.categories.1.slug', 'bebidas');
        $this->deleteJson('/api/admin/inventory/categories/bebidas')->assertOk();

        $this->getJson(self::REPORT)->assertJsonPath('data.categories', [
            ['slug' => null, 'name' => 'Sin categoría', 'category_deleted' => false, 'units' => 2, 'total' => 8000, 'cost' => 5000, 'profit' => 3000],
            ['slug' => null, 'name' => 'Bebidas', 'category_deleted' => true, 'units' => 1, 'total' => 4000, 'cost' => 2500, 'profit' => 1500],
        ]);
    }
}
