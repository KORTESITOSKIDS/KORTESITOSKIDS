<?php

namespace App\Actions\Inventory;

use App\Exceptions\ApiException;
use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

// Past sales keep the category of their day: only the product changes.
class MoveProduct
{
    public function handle(User $editor, Product $product, array $data): Product
    {
        return DB::transaction(function () use ($editor, $product, $data) {
            $target = ProductCategory::query()->where('slug', $data['category'])->sharedLock()->first(['id', 'slug', 'name', 'active']);
            if (! $target) {
                throw ValidationException::withMessages(['category' => 'La categoría de destino ya no existe.']);
            }

            if (! $target->active) {
                throw ValidationException::withMessages(['category' => 'Esa categoría está oculta. Muéstrala para usarla.']);
            }

            $current = Product::query()->with('category')->lockForUpdate()->findOrFail($product->id);
            if ($current->category->slug !== $data['expected_category'] || $current->updated_at?->toJSON() !== $data['expected_updated_at']) {
                throw new ApiException(409, 'El producto cambió mientras lo movías. Revisa su categoría e inténtalo de nuevo.');
            }

            if ($current->product_category_id !== $target->id) {
                $current->product_category_id = $target->id;
                $current->updated_by = $editor->id;
                $current->save();
            }

            return $current->load('category', 'editor:id,name');
        }, attempts: 3);
    }
}
