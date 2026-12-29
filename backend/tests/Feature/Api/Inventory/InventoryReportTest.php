<?php

namespace Tests\Feature\Api\Inventory;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class InventoryReportTest extends TestCase
{
    use InventoryTestHelpers;
    use RefreshDatabase;

    public function test_the_monthly_report_adds_up_the_movements_of_the_month(): void
    {
        Carbon::setTestNow('2026-12-20 15:00:00');
        $this->actAsAdmin();
        $soda = $this->createProduct(['initial_stock' => 20]);
        $chips = $this->createProduct(['name' => 'Papitas', 'purchase_price' => 1500, 'sale_price' => 3000, 'initial_stock' => 10]);
        $gel = $this->createProduct(['name' => 'Gel', 'type' => 'supply', 'purchase_price' => 8000, 'initial_stock' => 4]);

        $this->move($soda, ['type' => 'sale', 'quantity' => 3, 'moved_on' => '2026-12-02']);
        $this->move($chips, ['type' => 'sale', 'quantity' => 2, 'moved_on' => '2026-12-05']);
        $wrong = $this->move($chips, ['type' => 'sale', 'quantity' => 5, 'moved_on' => '2026-12-06'])->json('data.movement.id');
        $this->postJson("/api/admin/inventory/movements/{$wrong}/reversal", ['reason' => 'Error'])->assertCreated();
        $this->move($gel, ['type' => 'internal_use', 'quantity' => 1, 'moved_on' => '2026-12-07']);
        $this->move($soda, ['type' => 'sale', 'quantity' => 1, 'moved_on' => '2026-11-30']);

        $this->editProduct($soda, ['sale_price' => 9000])->assertOk();

        $this->getJson('/api/admin/inventory/report?month=2026-12')
            ->assertOk()
            ->assertJsonPath('data.sales', [
                ['sku' => $soda, 'name' => 'Gaseosa', 'units' => 3, 'total' => 12000, 'cost' => 7500, 'profit' => 4500, 'price' => ['first' => 4000, 'last' => 4000, 'since' => null]],
                ['sku' => $chips, 'name' => 'Papitas', 'units' => 2, 'total' => 6000, 'cost' => 3000, 'profit' => 3000, 'price' => ['first' => 3000, 'last' => 3000, 'since' => null]],
            ])
            ->assertJsonPath('data.consumption', [
                ['sku' => $gel, 'name' => 'Gel', 'type' => 'supply', 'units' => 1, 'cost' => 8000],
            ])
            ->assertJsonPath('data.totals', [
                'units_sold' => 5, 'total_sold' => 18000, 'cost_sold' => 10500, 'profit' => 7500, 'units_consumed' => 1, 'consumption_cost' => 8000,
            ]);

        $this->getJson('/api/admin/inventory/report?month=diciembre')->assertUnprocessable();
    }

    public function test_the_report_shows_a_price_change_and_ignores_reversed_sales(): void
    {
        Carbon::setTestNow('2026-12-20 15:00:00');
        $this->actAsAdmin();
        $soda = $this->createProduct(['sale_price' => 3000, 'initial_stock' => 20]);
        $this->move($soda, ['type' => 'sale', 'quantity' => 2, 'moved_on' => '2026-12-08']);

        $this->editProduct($soda, ['sale_price' => 3500])->assertOk();
        $this->move($soda, ['type' => 'sale', 'quantity' => 1, 'moved_on' => '2026-12-12']);
        $this->move($soda, ['type' => 'sale', 'quantity' => 1, 'moved_on' => '2026-12-14']);

        $this->editProduct($soda, ['sale_price' => 9000])->assertOk();
        $wrong = $this->move($soda, ['type' => 'sale', 'quantity' => 1])->json('data.movement.id');
        $this->postJson("/api/admin/inventory/movements/{$wrong}/reversal", ['reason' => 'Error'])->assertCreated();

        $this->getJson('/api/admin/inventory/report?month=2026-12')
            ->assertJsonPath('data.sales.0.total', 13000)
            ->assertJsonPath('data.sales.0.price', ['first' => 3000, 'last' => 3500, 'since' => '2026-12-12']);
    }

    // Totals above the 32-bit integer: PostgreSQL failed there, SQLite does not.
    public function test_the_report_adds_up_amounts_beyond_the_32_bit_integer(): void
    {
        Carbon::setTestNow('2026-12-20 15:00:00');
        $this->actAsAdmin();
        $sku = $this->createProduct(['purchase_price' => 1000000000, 'sale_price' => 1500000000, 'initial_stock' => 10]);
        $this->move($sku, ['type' => 'sale', 'quantity' => 2])->assertCreated();

        $this->getJson('/api/admin/inventory/report?month=2026-12')
            ->assertOk()
            ->assertJsonPath('data.sales.0.total', 3000000000)
            ->assertJsonPath('data.sales.0.cost', 2000000000)
            ->assertJsonPath('data.totals.profit', 1000000000)
            ->assertJsonPath('data.categories.0.total', 3000000000);
    }
}
