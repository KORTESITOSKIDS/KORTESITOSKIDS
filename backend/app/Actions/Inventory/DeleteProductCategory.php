<?php

namespace App\Actions\Inventory;

use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class DeleteProductCategory
{
    // A category with products, retired ones included, hands them over to another one first.
    public function handle(User $editor, ProductCategory $category, ?string $moveTo): void
    {
        DB::transaction(function () use ($editor, $category, $moveTo) {
            $locked = ProductCategory::query()
                ->where(fn ($query) => $query->whereKey($category->id)->when($moveTo, fn ($query) => $query->orWhere('slug', $moveTo)))
                ->orderBy('id')->lockForUpdate()->get();
            $current = $locked->find($category->id) ?? abort(404);

            if ($current->products()->exists()) {
                $target = $locked->where('slug', $moveTo)->except([$current->id])->first();
                if (! $target) {
                    throw ValidationException::withMessages(['move_to' => 'Elige a qué categoría pasar sus productos.']);
                }
                if (! $target->active) {
                    throw ValidationException::withMessages(['move_to' => 'Esa categoría está oculta. Muéstrala para usarla.']);
                }

                Product::query()->whereBelongsTo($current, 'category')
                    ->update(['product_category_id' => $target->id, 'updated_by' => $editor->id]);
            }

            $current->delete();
        });
    }
}
