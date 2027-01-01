<?php

namespace App\Actions\Services;

use App\Actions\Images\DeleteStoredImage;
use App\Actions\Images\StoreWebpImage;
use App\Actions\Videos\DeleteStoredVideo;
use App\Actions\Videos\StoreVideo;
use App\Exceptions\ApiException;
use App\Models\Category;
use App\Models\Service;
use App\Models\User;
use App\Models\Worker;
use App\Support\Cache\QueryCache;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Throwable;

class SaveService
{
    public function __construct(
        private StoreWebpImage $storeImage,
        private DeleteStoredImage $deleteImage,
        private QueryCache $cache,
        private StoreVideo $storeVideo,
        private DeleteStoredVideo $deleteVideo,
    ) {}

    public function handle(User $editor, array $data, ?UploadedFile $image, ?Service $service = null, ?UploadedFile $video = null): Service
    {
        $this->ensureCurrent($service, $data);
        $newPath = null;
        $newVideoPath = null;

        try {
            $newPath = $image ? $this->storeImage->handle($image, 'services', 800) : null;
            $newVideoPath = $video ? $this->storeVideo->handle($video, 'services/videos') : null;
            [$saved, $oldPath, $oldVideoPath] = retry(3, fn () => DB::transaction(
                fn () => $this->persist($editor, $data, $newPath, $service, $newVideoPath),
                attempts: 3,
            ), when: fn (Throwable $error) => $error instanceof UniqueConstraintViolationException);
        } catch (Throwable $error) {
            $this->deleteImage->handle($newPath);
            $this->deleteVideo->handle($newVideoPath);

            throw $error;
        }

        $this->deleteImage->handle($oldPath);
        $this->deleteVideo->handle($oldVideoPath);

        return $saved;
    }

    private function persist(User $editor, array $data, ?string $newPath, ?Service $service, ?string $newVideoPath): array
    {
        $category = null;
        $slug = $data['category_slug'] ?? null;
        if ($slug !== null && ! $category = Category::query()->where('slug', $slug)->sharedLock()->first(['id'])) {
            throw ValidationException::withMessages(['category_slug' => 'La categoría seleccionada ya no está disponible.']);
        }

        $saved = $service ? Service::query()->lockForUpdate()->findOrFail($service->id) : new Service;
        $this->ensureCurrent($service ? $saved : null, $data);
        $saved->fill(Arr::except($data, ['category_slug', 'image', 'remove_image', 'video', 'remove_video', 'worker_ids', 'expected_version']));
        if (array_key_exists('category_slug', $data)) {
            $saved->category_id = $category?->id;
        }

        if (! $saved->exists) {
            $saved->reference = 'SRV-'.random_int(10000000, 99999999);
        }

        if (! $saved->exists || $saved->isDirty('name')) {
            $saved->slug = $this->slug($saved->name);
        }

        $oldPath = null;
        if ($newPath !== null || ($data['remove_image'] ?? false)) {
            $oldPath = $saved->image_path;
            $saved->image_path = $newPath;
        }

        $oldVideoPath = null;
        if ($newVideoPath !== null || ($data['remove_video'] ?? false)) {
            $oldVideoPath = $saved->video_path;
            $saved->video_path = $newVideoPath;
        }

        [$added, $removed] = $this->workerChanges($saved, $data['worker_ids'] ?? null);
        $changed = ! $saved->exists || $saved->isDirty() || $added || $removed;
        if ($changed) {
            if ($saved->exists) {
                $saved->version++;
            }
            $saved->updated_by = $editor->id;
            $saved->updated_at = $saved->freshTimestamp();
            $saved->save();
        }

        if ($removed) {
            $saved->workers()->detach($removed);
        }

        if ($added) {
            $saved->workers()->attach($added, ['updated_by' => $editor->id, 'updated_at' => $saved->updated_at]);
        }

        if ($changed) {
            $this->cache->invalidate(QueryCache::SERVICES);
            $this->cache->invalidate(QueryCache::CATEGORIES);
        }

        return [$saved->load('category:id,slug', 'workers.user:id,name,avatar,role,active', 'workers.workerType:id,code,name'), $oldPath, $oldVideoPath];
    }

    private function ensureCurrent(?Service $service, array $data): void
    {
        // A form loaded before another edit would overwrite it.
        if ($service && $service->version !== (int) $data['expected_version']) {
            throw new ApiException(409, 'Alguien más cambió este servicio. Revisa los datos actuales y vuelve a guardar.');
        }
    }

    private function workerChanges(Service $service, ?array $workerIds): array
    {
        if ($workerIds === null) {
            return [[], []];
        }

        $requested = array_map(strtolower(...), $workerIds);
        $current = $service->exists ? $service->workers()->allRelatedIds()->all() : [];
        $added = array_values(array_diff($requested, $current));
        $removed = array_values(array_diff($current, $requested));

        if ($added && Worker::query()->assignable()->whereKey($added)
            ->orderBy('workers.id')->lockForUpdate()->get(['workers.id'])->count() !== count($added)) {
            throw ValidationException::withMessages(['worker_ids' => 'Selecciona únicamente trabajadores con una cuenta activa.']);
        }

        return [$added, $removed];
    }

    private function slug(string $name): string
    {
        $base = Str::slug($name) ?: 'servicio';
        $slug = Str::limit($base, 120, '');

        return Service::query()->where('slug', $slug)->exists()
            ? Str::limit($base, 83, '').'-'.Str::uuid()
            : $slug;
    }
}
