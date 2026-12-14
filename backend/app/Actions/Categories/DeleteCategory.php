<?php

namespace App\Actions\Categories;

use App\Actions\Images\DeleteStoredImage;
use App\Models\Category;
use Illuminate\Support\Facades\DB;

class DeleteCategory
{
    public function __construct(private DeleteStoredImage $deleteImage) {}

    public function handle(Category $category): void
    {
        $imagePath = DB::transaction(function () use ($category) {
            $current = Category::query()->lockForUpdate()->findOrFail($category->id);
            $current->delete();

            return $current->image_path;
        });

        $this->deleteImage->handle($imagePath);
    }
}
