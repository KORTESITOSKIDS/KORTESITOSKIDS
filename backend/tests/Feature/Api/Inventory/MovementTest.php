<?php

namespace Tests\Feature\Api\Inventory;

use App\Models\InventoryMovement;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class MovementTest extends TestCase
{
    use InventoryTestHelpers;
    use RefreshDatabase;

    public function test_entries_sales_and_adjustments_update_the_stock(): void
    {
        $this->actAsAdmin();
        $sku = $this->createProduct();

        $this->move($sku, ['type' => 'entry', 'quantity' => 10, 'unit_cost' => 2800])
            ->assertCreated()
            ->assertJsonPath('data.movement.quantity', 10)
            ->assertJsonPath('data.movement.stock_after', 10)
            ->assertJsonPath('data.product.stock', 10)
            ->assertJsonPath('data.product.purchase_price', 2800);

        $this->move($sku, ['type' => 'sale', 'quantity' => 3])
            ->assertJsonPath('data.movement.quantity', -3)
            ->assertJsonPath('data.movement.unit_price', 4000)
            ->assertJsonPath('data.movement.unit_cost', 2800);
        $this->move($sku, ['type' => 'adjustment', 'quantity' => 4])
            ->assertJsonPath('data.movement.quantity', -3)
            ->assertJsonPath('data.product.stock', 4);

        $this->assertSame(4, InventoryMovement::query()->sum('quantity'));
    }

    public function test_only_supplies_have_internal_use(): void
    {
        $this->actAsAdmin();
        $gel = $this->createProduct(['name' => 'Gel', 'type' => 'supply', 'initial_stock' => 3]);
        $soda = $this->createProduct(['initial_stock' => 3]);

        $this->move($gel, ['type' => 'internal_use', 'quantity' => 1])
            ->assertCreated()
            ->assertJsonPath('data.movement.unit_price', null)
            ->assertJsonPath('data.product.stock', 2);
        $this->move($soda, ['type' => 'internal_use', 'quantity' => 1])->assertJsonValidationErrors('type');
        $this->getJson("/api/admin/inventory/products/{$soda}")->assertJsonPath('data.stock', 3);
    }

    public function test_a_sale_keeps_its_price_after_the_price_changes(): void
    {
        $this->actAsAdmin();
        $sku = $this->createProduct(['initial_stock' => 5]);
        $sale = $this->move($sku, ['type' => 'sale', 'quantity' => 1])->json('data.movement.id');

        $this->putJson('/api/admin/inventory/products/'.$sku, $this->productPayload(['sale_price' => 6000]))->assertOk();
        $this->move($sku, ['type' => 'sale', 'quantity' => 1])->assertJsonPath('data.movement.unit_price', 6000);

        $this->assertDatabaseHas('inventory_movements', ['id' => $sale, 'unit_price' => 4000, 'unit_cost' => 2500]);
        $this->assertSame('Gaseosa', InventoryMovement::query()->find($sale)->product_snapshot['name']);
    }

    public function test_the_stock_never_goes_below_zero_and_supplies_are_not_sold(): void
    {
        $this->actAsAdmin();
        $sku = $this->createProduct(['initial_stock' => 2]);
        $supply = $this->createProduct(['name' => 'Gel', 'type' => 'supply', 'initial_stock' => 2]);

        $this->move($sku, ['type' => 'sale', 'quantity' => 3])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['quantity' => 'Solo hay 2 unidades disponibles.']);
        $this->move($supply, ['type' => 'sale', 'quantity' => 1])->assertJsonValidationErrors('type');
        $this->move($sku, ['type' => 'adjustment', 'quantity' => 2])->assertJsonValidationErrors('quantity');
        $this->move($sku, ['type' => 'entry', 'quantity' => 1])->assertJsonValidationErrors('unit_cost');
        $this->move($sku, ['type' => 'sale', 'quantity' => 1, 'moved_on' => now()->addDays(3)->toDateString()])
            ->assertJsonValidationErrors('moved_on');
        $this->move($sku, ['type' => 'sale', 'quantity' => 1, 'reason' => ''])->assertJsonValidationErrors('reason');

        $this->getJson("/api/admin/inventory/products/{$sku}")->assertJsonPath('data.stock', 2);
    }

    public function test_a_reversal_mirrors_the_movement_only_once(): void
    {
        $this->actAsAdmin();
        $sku = $this->createProduct(['initial_stock' => 10]);
        $sale = $this->move($sku, ['type' => 'sale', 'quantity' => 2])->json('data.movement.id');

        $reversal = $this->postJson("/api/admin/inventory/movements/{$sale}/reversal", ['reason' => 'Se registró por error'])
            ->assertCreated()
            ->assertJsonPath('data.movement.type', 'sale')
            ->assertJsonPath('data.movement.quantity', 2)
            ->assertJsonPath('data.movement.unit_price', 4000)
            ->assertJsonPath('data.movement.is_reversal', true)
            ->assertJsonPath('data.movement.reason', 'Anulación: Se registró por error')
            ->assertJsonPath('data.product.stock', 10)
            ->json('data.movement.id');

        $this->postJson("/api/admin/inventory/movements/{$sale}/reversal", ['reason' => 'Otra vez'])->assertStatus(409);
        $this->postJson("/api/admin/inventory/movements/{$reversal}/reversal", ['reason' => 'Otra vez'])->assertUnprocessable();
        $this->getJson("/api/admin/inventory/products/{$sku}/movements")
            ->assertJsonPath('data.0.is_reversal', true)
            ->assertJsonPath('data.0.reverses', ['id' => $sale, 'type' => 'sale', 'quantity' => -2, 'moved_on' => now(config('app.business_timezone'))->toDateString()])
            ->assertJsonPath('data.0.stock_before', 8)
            ->assertJsonPath('data.0.stock_after', 10)
            ->assertJsonPath('data.0.reversal', null)
            ->assertJsonPath('data.1.stock_before', 10)
            ->assertJsonPath('data.1.stock_after', 8)
            ->assertJsonPath('data.1.reversed', true)
            ->assertJsonPath('data.1.reversal.id', $reversal)
            ->assertJsonPath('data.1.reversal.reason', 'Se registró por error')
            ->assertJsonPath('data.1.reversal.created_by', $this->admin->name)
            ->assertJsonPath('data.1.reverses', null);

        $this->getJson('/api/admin/inventory/movements')->assertJsonPath('data.1.reversal.reason', 'Se registró por error');
    }

    public function test_an_entry_cannot_be_reversed_when_its_units_were_already_used(): void
    {
        $this->actAsAdmin();
        $sku = $this->createProduct();
        $entry = $this->move($sku, ['type' => 'entry', 'quantity' => 5, 'unit_cost' => 2500])->json('data.movement.id');
        $this->move($sku, ['type' => 'sale', 'quantity' => 4])->assertCreated();

        $this->postJson("/api/admin/inventory/movements/{$entry}/reversal", ['reason' => 'Error'])
            ->assertUnprocessable()
            ->assertJsonPath('message', 'No se puede anular: solo quedan 1 unidades.');
    }

    public function test_the_full_history_mixes_products_by_day(): void
    {
        $this->actAsAdmin();
        $soda = $this->createProduct();
        $chips = $this->createProduct(['name' => 'Papitas']);
        $this->move($soda, ['type' => 'entry', 'quantity' => 5, 'unit_cost' => 2500]);
        $this->move($chips, ['type' => 'entry', 'quantity' => 5, 'unit_cost' => 1500, 'moved_on' => '2026-01-15']);

        $this->getJson('/api/admin/inventory/movements')
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.product.sku', $soda)
            ->assertJsonPath('data.1.product.sku', $chips)
            ->assertJsonPath('meta.total', 2)
            ->assertJsonPath('meta.per_page', 10);
    }

    public function test_history_finds_an_exact_uuid_across_pages_and_respects_the_product(): void
    {
        $this->actAsAdmin();
        $sku = $this->createProduct(['initial_stock' => 20]);
        $other = $this->createProduct(['name' => 'Papitas']);
        $sale = $this->move($sku, ['type' => 'sale', 'quantity' => 2, 'moved_on' => '2026-01-01'])
            ->assertCreated()->json('data.movement.id');

        for ($index = 0; $index < 10; $index++) {
            $this->move($sku, ['type' => 'sale', 'quantity' => 1])->assertCreated();
        }

        $history = '/api/admin/inventory/movements';
        $this->getJson($history)->assertOk()->assertJsonMissing(['id' => $sale]);
        $this->getJson($history.'?movement_id='.strtoupper($sale))
            ->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.id', $sale)
            ->assertJsonPath('data.0.stock_before', 20)->assertJsonPath('data.0.stock_after', 18)
            ->assertJsonPath('meta.total', 1);
        $this->getJson("/api/admin/inventory/products/{$sku}/movements?movement_id={$sale}")
            ->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.id', $sale);
        $this->getJson("/api/admin/inventory/products/{$other}/movements?movement_id={$sale}")
            ->assertOk()->assertJsonCount(0, 'data');
        $this->getJson($history.'?movement_id='.Str::uuid())->assertOk()->assertJsonCount(0, 'data');
        $this->getJson($history.'?movement_id=invalid')->assertJsonValidationErrors('movement_id');
    }

    public function test_inactive_products_do_not_receive_movements(): void
    {
        $this->actAsAdmin();
        $sku = $this->createProduct(['initial_stock' => 3, 'active' => false]);

        $this->move($sku, ['type' => 'sale', 'quantity' => 1])
            ->assertJsonValidationErrors(['type' => 'Activa el producto para registrar movimientos.']);
    }
}
