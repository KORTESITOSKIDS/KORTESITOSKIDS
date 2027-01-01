<?php

namespace App\Actions\Categories;

use App\Actions\Images\DeleteStoredImage;
use App\Models\Category;
use App\Support\Cache\QueryCache;
use Illuminate\Support\Facades\DB;

class DeleteCategory
{
    public function __construct(private DeleteStoredImage $deleteImage, private QueryCache $cache) {}

    public function handle(Category $category): void
    {
        $imagePath = DB::transaction(function () use ($category) {
            $current = Category::query()->lockForUpdate()->findOrFail($category->id);
            DB::table('services')->where('category_id', $current->id)->increment('version');
            $current->delete();
            $this->cache->invalidate(QueryCache::SERVICES);
            $this->cache->invalidate(QueryCache::CATEGORIES);

            return $current->image_path;
        }, attempts: 3);

        $this->deleteImage->handle($imagePath);
    }
}
