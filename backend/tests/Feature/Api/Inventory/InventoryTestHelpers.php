<?php

namespace Tests\Feature\Api\Inventory;

use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Str;
use Illuminate\Testing\TestResponse;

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

    // Saves with the version the edit form would have open.
    protected function editProduct(string $sku, array $overrides = []): TestResponse
    {
        $version = $this->getJson("/api/admin/inventory/products/{$sku}")->json('data.version');

        return $this->putJson("/api/admin/inventory/products/{$sku}", $this->productPayload(array_merge(['expected_version' => $version], $overrides)));
    }

    protected function move(string $sku, array $data)
    {
        return $this->postJson("/api/admin/inventory/products/{$sku}/movements", array_merge([
            'reason' => 'Prueba',
            'moved_on' => now(config('app.business_timezone'))->toDateString(),
            'request_key' => (string) Str::uuid(),
        ], $data));
    }

    // Registers the movement on its own day, as someone would: a date more than a week back is refused.
    protected function moveOn(string $day, string $sku, array $data)
    {
        $previous = Carbon::getTestNow();
        Carbon::setTestNow(Carbon::parse($day.' 12:00', config('app.business_timezone')));
        try {
            return $this->move($sku, array_merge($data, ['moved_on' => $day]));
        } finally {
            Carbon::setTestNow($previous);
        }
    }
}
