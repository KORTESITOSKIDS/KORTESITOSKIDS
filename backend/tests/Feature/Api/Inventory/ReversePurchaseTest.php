<?php

namespace Tests\Feature\Api\Inventory;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class ReversePurchaseTest extends TestCase
{
    use InventoryTestHelpers;
    use RefreshDatabase;

    private function purchase(string $sku, int $cost): string
    {
        return $this->move($sku, ['type' => 'entry', 'quantity' => 5, 'unit_cost' => $cost])->assertCreated()->json('data.movement.id');
    }

    private function reverse(string $id): TestResponse
    {
        return $this->postJson("/api/admin/inventory/movements/{$id}/reversal", ['reason' => 'Costo mal digitado'])->assertCreated();
    }

    public function test_reversing_the_last_purchase_brings_back_the_price_it_replaced(): void
    {
        $this->actAsAdmin();
        $sku = $this->createProduct(['purchase_price' => 1800, 'initial_stock' => 4]);
        $version = $this->getJson("/api/admin/inventory/products/{$sku}")->json('data.version');
        $wrong = $this->purchase($sku, 2500);

        $this->reverse($wrong)
            ->assertJsonPath('message', 'Movimiento anulado. El precio de compra volvió a $ 1.800.')
            ->assertJsonPath('data.product.purchase_price', 1800)
            ->assertJsonPath('data.product.version', $version + 2);
        $this->move($sku, ['type' => 'sale', 'quantity' => 1])->assertCreated()->assertJsonPath('data.movement.unit_cost', 1800);
    }

    public function test_an_older_purchase_keeps_the_price_of_a_newer_one_until_both_are_reversed(): void
    {
        $this->actAsAdmin();
        $sku = $this->createProduct(['purchase_price' => 1800, 'initial_stock' => 4]);
        $first = $this->purchase($sku, 2000);
        $second = $this->purchase($sku, 2500);

        $this->reverse($first)
            ->assertJsonPath('message', 'Movimiento anulado.')
            ->assertJsonPath('data.product.purchase_price', 2500);
        // The second purchase replaced the price of the first one, which no longer counts.
        $this->reverse($second)->assertJsonPath('data.product.purchase_price', 1800);
    }

    public function test_a_price_edited_after_the_purchase_stands(): void
    {
        $this->actAsAdmin();
        $sku = $this->createProduct(['purchase_price' => 1800, 'initial_stock' => 4]);
        $purchase = $this->purchase($sku, 2500);
        $this->editProduct($sku, ['purchase_price' => 2700])->assertOk();

        $this->reverse($purchase)
            ->assertJsonPath('message', 'Movimiento anulado.')
            ->assertJsonPath('data.product.purchase_price', 2700);
    }

    public function test_reversing_a_sale_leaves_the_price_and_the_version_alone(): void
    {
        $this->actAsAdmin();
        $sku = $this->createProduct(['purchase_price' => 1800, 'initial_stock' => 4]);
        $version = $this->getJson("/api/admin/inventory/products/{$sku}")->json('data.version');
        $sale = $this->move($sku, ['type' => 'sale', 'quantity' => 1])->assertCreated()->json('data.movement.id');

        $this->reverse($sale)
            ->assertJsonPath('message', 'Movimiento anulado.')
            ->assertJsonPath('data.product.purchase_price', 1800)
            ->assertJsonPath('data.product.version', $version);
    }
}
