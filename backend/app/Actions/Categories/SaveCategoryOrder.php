<?php

namespace App\Actions\Categories;

use App\Exceptions\ApiException;
use App\Models\Category;
use App\Support\Cache\QueryCache;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

class SaveCategoryOrder
{
    public function __construct(private QueryCache $cache) {}

    public function handle(array $slugs): Collection
    {
        return DB::transaction(function () use ($slugs) {
            $ids = Category::query()->lockForUpdate()->pluck('id', 'slug');

            // The order must name every current category, so a list from before a change is rejected.
            if ($ids->count() !== count($slugs) || $ids->keys()->diff($slugs)->isNotEmpty()) {
                throw new ApiException(409, 'Las categorías cambiaron. Revisa el orden e inténtalo de nuevo.');
            }

            foreach (array_values($slugs) as $index => $slug) {
                DB::table('categories')->where('id', $ids[$slug])->update(['position' => $index + 1]);
            }
            $this->cache->invalidate(QueryCache::CATEGORIES);

            return Category::query()->with('editor:id,name,email')->ordered()->get();
        }, attempts: 3);
    }
}
