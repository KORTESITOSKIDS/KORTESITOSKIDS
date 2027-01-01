<?php

namespace App\Actions\Services;

use App\Exceptions\ApiException;
use App\Models\Category;
use App\Models\Service;
use App\Models\User;
use App\Support\Cache\QueryCache;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class MoveService
{
    public function __construct(private QueryCache $cache) {}

    public function handle(Service $service, User $editor, array $data): Service
    {
        return DB::transaction(function () use ($service, $editor, $data) {
            $destination = null;
            if ($data['category_slug'] !== null) {
                $destination = Category::query()->where('slug', $data['category_slug'])->sharedLock()->value('id');
                if ($destination === null) {
                    throw ValidationException::withMessages(['category_slug' => 'La categoría seleccionada ya no está disponible.']);
                }
            }

            $current = Service::query()->lockForUpdate()->findOrFail($service->id);
            // A renamed origin category no longer matches the slug the board sent.
            $origin = $current->category_id === null ? null : Category::query()->whereKey($current->category_id)->value('slug');
            if ($origin !== $data['expected_category_slug'] || $current->version !== $data['expected_version']) {
                throw new ApiException(409, 'El servicio cambió. Revisa su categoría actual e inténtalo de nuevo.');
            }

            if ($current->category_id !== $destination) {
                $current->category_id = $destination;
                $current->updated_by = $editor->id;
                $current->version++;
                $current->save();
                $current->refresh();
                $this->cache->invalidate(QueryCache::SERVICES);
                $this->cache->invalidate(QueryCache::CATEGORIES);
            }

            return $current->load('category:id,slug', 'editor:id,name,avatar');
        }, attempts: 3);
    }
}
