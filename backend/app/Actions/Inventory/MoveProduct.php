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
            $targetId = null;
            if ($data['category'] !== null) {
                $targetId = ProductCategory::query()->where('slug', $data['category'])->sharedLock()->value('id');
                if ($targetId === null) {
                    throw ValidationException::withMessages(['category' => 'La categoría de destino ya no existe.']);
                }
            }

            $current = Product::query()->with('category')->lockForUpdate()->findOrFail($product->id);
            if ($current->category?->slug !== $data['expected_category'] || $current->version !== $data['expected_version']) {
                throw new ApiException(409, 'El producto cambió mientras lo movías. Revisa su categoría e inténtalo de nuevo.');
            }

            if ($current->product_category_id !== $targetId) {
                $current->product_category_id = $targetId;
                $current->version++;
                $current->updated_by = $editor->id;
                $current->save();
            }

            return $current->load('category', 'editor:id,name');
        }, attempts: 3);
    }
}
