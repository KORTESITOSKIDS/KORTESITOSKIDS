<?php

namespace App\Actions\Inventory;

use App\Enums\MovementType;
use App\Enums\ProductType;
use App\Exceptions\ApiException;
use App\Models\InventoryMovement;
use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Throwable;

class SaveProduct
{
    public function handle(User $editor, array $data, ?Product $product = null): Product
    {
        try {
            $saved = retry(3, fn () => DB::transaction(
                fn () => $this->persist($editor, $data, $product),
            ), when: fn (Throwable $error) => $error instanceof UniqueConstraintViolationException);
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages(['name' => 'Ya existe un producto con ese nombre.']);
        }

        return $saved->load('category', 'editor:id,name');
    }

    private function persist(User $editor, array $data, ?Product $product): Product
    {
        $category = null;
        if ($data['category'] !== null) {
            $category = ProductCategory::query()->where('slug', $data['category'])->sharedLock()->first(['id', 'active']);
            if (! $category) {
                throw ValidationException::withMessages(['category' => 'La categoría seleccionada ya no existe.']);
            }
        }

        $saved = $product ? Product::query()->lockForUpdate()->findOrFail($product->id) : new Product;
        // A form opened before another edit or move would overwrite it.
        if ($product && $saved->version !== (int) $data['expected_version']) {
            throw new ApiException(409, 'Alguien más cambió este producto. Revisa los datos actuales y vuelve a guardar.');
        }
        // A hidden category keeps its products, but does not receive new ones.
        if ($category && ! $category->active && $saved->product_category_id !== $category->id) {
            throw ValidationException::withMessages(['category' => 'Esa categoría está oculta. Muéstrala para usarla.']);
        }
        $saved->fill(Arr::only($data, ['name', 'type', 'purchase_price', 'sale_price', 'min_stock', 'active']));
        $saved->product_category_id = $category?->id;

        if ($saved->type === ProductType::Supply) {
            $saved->sale_price = null;
        }

        if (! $saved->exists) {
            $saved->sku = 'PRD-'.random_int(10000000, 99999999);
            $saved->stock = 0;
            $saved->created_by = $editor->id;
        }

        if ($saved->isDirty()) {
            if ($saved->exists) {
                $saved->version++;
            }
            $saved->updated_by = $editor->id;
            $saved->save();
        }

        $initialStock = (int) ($data['initial_stock'] ?? 0);
        if (! $product && $initialStock > 0) {
            $this->registerInitialStock($editor, $saved, $initialStock);
        }

        return $saved;
    }

    // The starting quantity is the first entry, so every unit in stock has a row in the history.
    private function registerInitialStock(User $editor, Product $product, int $quantity): void
    {
        $product->stock = $quantity;
        $product->save();

        InventoryMovement::record($product->load('category'), $editor, [
            'product_category_id' => $product->product_category_id,
            'type' => MovementType::Entry,
            'quantity' => $quantity,
            'unit_cost' => $product->purchase_price,
            'unit_price' => null,
            'stock_after' => $quantity,
            'reason' => 'Cantidad inicial',
            'moved_on' => now(config('app.business_timezone'))->toDateString(),
        ]);
    }
}
