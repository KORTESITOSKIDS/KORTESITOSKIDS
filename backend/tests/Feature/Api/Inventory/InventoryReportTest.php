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

        $this->putJson('/api/admin/inventory/products/'.$soda, $this->productPayload(['sale_price' => 9000]))->assertOk();

        $this->getJson('/api/admin/inventory/report?month=2026-12')
            ->assertOk()
            ->assertJsonPath('data.sales', [
                ['sku' => $soda, 'name' => 'Gaseosa', 'units' => 3, 'total' => 12000, 'cost' => 7500, 'profit' => 4500],
                ['sku' => $chips, 'name' => 'Papitas', 'units' => 2, 'total' => 6000, 'cost' => 3000, 'profit' => 3000],
            ])
            ->assertJsonPath('data.consumption', [
                ['sku' => $gel, 'name' => 'Gel', 'type' => 'supply', 'units' => 1, 'cost' => 8000],
            ])
            ->assertJsonPath('data.totals', [
                'units_sold' => 5, 'total_sold' => 18000, 'cost_sold' => 10500, 'profit' => 7500, 'consumption_cost' => 8000,
            ]);

        $this->getJson('/api/admin/inventory/report?month=diciembre')->assertUnprocessable();
    }
}
