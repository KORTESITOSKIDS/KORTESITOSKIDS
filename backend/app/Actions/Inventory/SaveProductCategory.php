<?php

namespace App\Actions\Inventory;

use App\Models\ProductCategory;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Throwable;

class SaveProductCategory
{
    // $active null keeps the current visibility; a new category starts visible.
    public function handle(User $editor, string $name, ?ProductCategory $category = null, ?bool $active = null): ProductCategory
    {
        try {
            return retry(3, fn () => DB::transaction(function () use ($editor, $name, $category, $active) {
                $saved = $category ? ProductCategory::query()->lockForUpdate()->findOrFail($category->id) : new ProductCategory;
                $saved->name = $name;
                if ($active !== null) {
                    $saved->active = $active;
                }

                if (! $saved->exists) {
                    $saved->active = $active ?? true;
                    $saved->slug = $this->newSlug($name);
                    $saved->created_by = $editor->id;
                }

                if ($saved->isDirty()) {
                    $saved->updated_by = $editor->id;
                    $saved->save();
                }

                return $saved;
            }), when: fn (Throwable $error) => $error instanceof UniqueConstraintViolationException);
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages(['name' => 'Ya existe una categoría de inventario con ese nombre.']);
        }
    }

    // The slug is public and never changes, so links keep working after a rename.
    private function newSlug(string $name): string
    {
        $base = Str::limit(Str::slug($name), 50, '') ?: 'categoria';

        return ProductCategory::query()->where('slug', $base)->exists()
            ? $base.'-'.Str::lower(Str::random(6))
            : $base;
    }
}
