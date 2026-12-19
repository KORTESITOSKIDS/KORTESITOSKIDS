<?php

namespace Tests\Feature\Api\Inventory;

use App\Models\User;

trait InventoryTestHelpers
{
    protected User $admin;

    protected function actAsAdmin(): void
    {
        $this->admin = User::factory()->admin()->create();
        $this->fromFrontend()->actingAs($this->admin);
        $this->postJson('/api/admin/inventory/categories', ['name' => 'Bebidas'])->assertCreated();
    }

    protected function productPayload(array $overrides = []): array
    {
        return array_merge([
            'name' => 'Gaseosa',
            'type' => 'sale',
            'category' => 'bebidas',
            'purchase_price' => 2500,
            'sale_price' => 4000,
            'min_stock' => 3,
            'active' => true,
        ], $overrides);
    }

    protected function createProduct(array $overrides = []): string
    {
        return $this->postJson('/api/admin/inventory/products', $this->productPayload($overrides))
            ->assertCreated()->json('data.sku');
    }

    protected function move(string $sku, array $data)
    {
        return $this->postJson("/api/admin/inventory/products/{$sku}/movements", array_merge([
            'reason' => 'Prueba',
            'moved_on' => now(config('app.business_timezone'))->toDateString(),
        ], $data));
    }
}
