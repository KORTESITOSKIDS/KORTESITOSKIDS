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
        $destination = $data['category_id'] === null ? null : strtolower($data['category_id']);
        $expected = $data['expected_category_id'] === null ? null : strtolower($data['expected_category_id']);

        return DB::transaction(function () use ($service, $editor, $data, $destination, $expected) {
            if ($destination !== null && ! Category::query()->whereKey($destination)->sharedLock()->first(['id'])) {
                throw ValidationException::withMessages(['category_id' => 'La categoría seleccionada ya no está disponible.']);
            }

            $current = Service::query()->lockForUpdate()->findOrFail($service->id);
            if ($current->category_id !== $expected || $current->version !== $data['expected_version']) {
                throw new ApiException(409, 'El servicio cambió. Revisa su categoría actual e inténtalo de nuevo.');
            }

            if ($current->category_id !== $destination) {
                $current->category_id = $destination;
                $current->updated_by = $editor->id;
                $current->version++;
                $current->save();
                $current->refresh();
                $this->cache->invalidate(QueryCache::SERVICES);
            }

            return $current->load('editor:id,name,avatar');
        }, attempts: 3);
    }
}
