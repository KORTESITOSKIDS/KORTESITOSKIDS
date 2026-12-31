<?php

namespace Tests\Feature\Api\Inventory;

use App\Models\InventoryMovement;
use App\Models\User;
use Carbon\Carbon;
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

        $this->editProduct($sku, ['sale_price' => 6000])->assertOk();
        $this->move($sku, ['type' => 'sale', 'quantity' => 1])->assertJsonPath('data.movement.unit_price', 6000);

        $this->assertDatabaseHas('inventory_movements', ['id' => $sale, 'unit_price' => 4000, 'unit_cost' => 2500]);
        $this->assertSame('Gaseosa', InventoryMovement::query()->find($sale)->snapshot['product']['name']);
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

    public function test_a_movement_can_be_dated_up_to_a_week_back_in_bogota_time(): void
    {
        $this->actAsAdmin();
        // 10:00 pm of December 20 in Bogotá is already December 21 in UTC.
        Carbon::setTestNow('2026-12-21 03:00:00');
        $sku = $this->createProduct(['initial_stock' => 5]);

        $this->move($sku, ['type' => 'sale', 'quantity' => 1, 'moved_on' => '2026-12-12'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['moved_on' => 'La fecha puede ser de hasta 7 días atrás.']);
        $this->move($sku, ['type' => 'sale', 'quantity' => 1, 'moved_on' => '2026-12-13'])->assertCreated();
        $this->move($sku, ['type' => 'sale', 'quantity' => 1, 'moved_on' => '2026-12-21'])->assertJsonValidationErrors('moved_on');

        $this->getJson("/api/admin/inventory/products/{$sku}")->assertJsonPath('data.stock', 4);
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
        $this->moveOn('2026-01-15', $chips, ['type' => 'entry', 'quantity' => 5, 'unit_cost' => 1500]);

        $this->getJson('/api/admin/inventory/movements')
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.snapshot.product.sku', $soda)
            ->assertJsonPath('data.1.snapshot.product.sku', $chips)
            ->assertJsonPath('meta.total', 2)
            ->assertJsonPath('meta.per_page', 10);
    }

    public function test_history_finds_an_exact_uuid_across_pages_and_respects_the_product(): void
    {
        $this->actAsAdmin();
        $sku = $this->createProduct(['initial_stock' => 20]);
        $other = $this->createProduct(['name' => 'Papitas']);
        $sale = $this->moveOn('2026-01-01', $sku, ['type' => 'sale', 'quantity' => 2])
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

    public function test_the_same_receipt_saves_the_movement_only_once(): void
    {
        $this->actAsAdmin();
        $sku = $this->createProduct(['initial_stock' => 2]);
        $sale = ['type' => 'sale', 'quantity' => 2, 'request_key' => (string) Str::uuid()];

        $first = $this->move($sku, $sale)
            ->assertCreated()
            ->assertJsonPath('message', 'Movimiento registrado.')
            ->json('data.movement.id');
        // The answer was lost and the stock is now 0: the retry still finds the first sale.
        $this->move($sku, $sale)
            ->assertOk()
            ->assertJsonPath('message', 'Este movimiento ya estaba registrado.')
            ->assertJsonPath('data.movement.id', $first)
            ->assertJsonPath('data.product.stock', 0);
        $this->assertSame(1, InventoryMovement::query()->where('type', 'sale')->count());

        $count = ['type' => 'adjustment', 'quantity' => 7, 'request_key' => (string) Str::uuid()];
        $this->move($sku, $count)->assertCreated();
        $this->move($sku, $count)->assertOk()->assertJsonPath('data.product.stock', 7);
        $this->assertSame(1, InventoryMovement::query()->where('type', 'adjustment')->count());
    }

    public function test_a_receipt_with_other_data_is_rejected_and_two_receipts_are_two_movements(): void
    {
        $this->actAsAdmin();
        $sku = $this->createProduct(['initial_stock' => 5]);
        $other = $this->createProduct(['name' => 'Agua', 'initial_stock' => 5]);
        $key = (string) Str::uuid();
        $this->move($sku, ['type' => 'sale', 'quantity' => 1, 'request_key' => $key])->assertCreated();

        $this->move($sku, ['type' => 'sale', 'quantity' => 2, 'request_key' => $key])
            ->assertConflict()
            ->assertJsonPath('message', 'Esta ventana ya registró un movimiento. Revisa el historial antes de registrar otro.');
        $this->move($sku, ['type' => 'sale', 'quantity' => 1, 'reason' => 'Otra', 'request_key' => $key])->assertConflict();
        $this->move($other, ['type' => 'sale', 'quantity' => 1, 'request_key' => $key])->assertConflict();

        // Two customers buying the same thing are two receipts.
        $this->move($sku, ['type' => 'sale', 'quantity' => 1])->assertCreated();
        $this->getJson('/api/admin/inventory/products/'.$sku)->assertJsonPath('data.stock', 3);
        $this->getJson('/api/admin/inventory/products/'.$other)->assertJsonPath('data.stock', 5);

        $this->move($sku, ['type' => 'sale', 'quantity' => 1, 'request_key' => null])
            ->assertJsonValidationErrors(['request_key' => 'Vuelve a abrir la ventana para registrar el movimiento.']);
    }

    public function test_the_snapshot_keeps_the_movement_product_category_and_author(): void
    {
        $this->actAsAdmin();
        $sku = $this->createProduct(['initial_stock' => 5]);
        $sale = $this->move($sku, ['type' => 'sale', 'quantity' => 2, 'reason' => 'Venta en el local'])->assertCreated()->json('data.movement');

        $this->assertSame([
            'movement' => [
                'id' => $sale['id'],
                'type' => 'sale',
                'quantity' => -2,
                'unit_cost' => 2500,
                'unit_price' => 4000,
                'stock_before' => 5,
                'stock_after' => 3,
                'reason' => 'Venta en el local',
                'moved_on' => $sale['moved_on'],
                'created_at' => $sale['created_at'],
                'reverses' => null,
            ],
            'product' => ['sku' => $sku, 'name' => 'Gaseosa', 'type' => 'sale', 'purchase_price' => 2500, 'sale_price' => 4000, 'min_stock' => 3, 'active' => true],
            'category' => ['slug' => 'bebidas', 'name' => 'Bebidas', 'active' => true],
            'author' => ['id' => $this->admin->id, 'name' => $this->admin->name, 'email' => $this->admin->email],
        ], $sale['snapshot']);
        $this->getJson("/api/admin/inventory/products/{$sku}/movements")
            ->assertJsonPath('data.1.snapshot.movement.reason', 'Cantidad inicial')
            ->assertJsonPath('data.1.snapshot.movement.stock_before', 0)
            ->assertJsonMissingPath('data.0.author')
            ->assertJsonMissingPath('data.0.created_by');
    }

    public function test_the_movement_keeps_the_data_of_that_day_after_everything_changes(): void
    {
        $this->actAsAdmin();
        [$name, $email] = [$this->admin->name, $this->admin->email];
        $sku = $this->createProduct(['initial_stock' => 5]);
        $this->move($sku, ['type' => 'sale', 'quantity' => 1])->assertCreated();

        $this->editProduct($sku, ['name' => 'Gaseosa 400 ml', 'purchase_price' => 3000, 'sale_price' => 5000, 'min_stock' => 8])->assertOk();
        $this->putJson('/api/admin/inventory/categories/bebidas', ['name' => 'Refrescos'])->assertOk();
        $this->admin->update(['name' => 'Otro nombre', 'email' => 'otro@example.test']);

        $this->getJson("/api/admin/inventory/products/{$sku}/movements")
            ->assertJsonPath('data.0.snapshot.product.name', 'Gaseosa')
            ->assertJsonPath('data.0.snapshot.product.purchase_price', 2500)
            ->assertJsonPath('data.0.snapshot.product.sale_price', 4000)
            ->assertJsonPath('data.0.snapshot.product.min_stock', 3)
            ->assertJsonPath('data.0.snapshot.category.name', 'Bebidas')
            ->assertJsonPath('data.0.snapshot.author.name', $name)
            ->assertJsonPath('data.0.snapshot.author.email', $email);
    }

    public function test_a_reversal_keeps_the_original_product_and_its_own_author(): void
    {
        $this->actAsAdmin();
        $sku = $this->createProduct(['initial_stock' => 5]);
        $sale = $this->move($sku, ['type' => 'sale', 'quantity' => 2])->json('data.movement');
        $this->editProduct($sku, ['name' => 'Gaseosa 400 ml'])->assertOk();

        $other = User::factory()->admin()->create(['name' => 'Bruno Díaz']);
        $this->actingAs($other);
        $reversal = $this->postJson("/api/admin/inventory/movements/{$sale['id']}/reversal", ['reason' => 'Error'])->assertCreated()->json('data.movement.snapshot');

        $this->assertSame('Gaseosa', $reversal['product']['name']);
        $this->assertSame(['id' => $other->id, 'name' => 'Bruno Díaz', 'email' => $other->email], $reversal['author']);
        $this->assertSame(['id' => $sale['id'], 'type' => 'sale', 'quantity' => -2, 'moved_on' => $sale['moved_on']], $reversal['movement']['reverses']);
        $this->assertSame([3, 5], [$reversal['movement']['stock_before'], $reversal['movement']['stock_after']]);
        $this->getJson("/api/admin/inventory/products/{$sku}/movements")->assertJsonPath('data.1.reversal.created_by', 'Bruno Díaz');
    }

    public function test_wrong_quantities_and_costs_are_explained_in_spanish(): void
    {
        $this->actAsAdmin();
        $sku = $this->createProduct(['initial_stock' => 5]);

        $this->move($sku, ['type' => 'sale', 'quantity' => 0])
            ->assertUnprocessable()
            ->assertJsonPath('message', 'Escribe una cantidad entre 1 y 1.000.000 unidades.');
        // An adjustment is the counted stock: 0 is valid, below 0 is not.
        $this->move($sku, ['type' => 'adjustment', 'quantity' => -1])
            ->assertJsonPath('message', 'Escribe las unidades contadas, entre 0 y 1.000.000.');
        $this->move($sku, ['type' => 'entry', 'quantity' => 1, 'unit_cost' => 3000000000])
            ->assertJsonPath('message', 'Escribe un costo por unidad entre $ 0 y $ 2.147.483.647.');
        $this->move($sku, ['type' => 'sale', 'quantity' => 1, 'reason' => 123])
            ->assertJsonValidationErrors(['reason' => 'Escribe el motivo del movimiento.']);

        $sale = $this->move($sku, ['type' => 'sale', 'quantity' => 1])->assertCreated()->json('data.movement.id');
        $this->postJson("/api/admin/inventory/movements/{$sale}/reversal", ['reason' => 123])
            ->assertJsonValidationErrors(['reason' => 'Escribe por qué anulas el movimiento.']);
        $this->move($sku, ['type' => 'adjustment', 'quantity' => 0])->assertCreated();
    }
}
