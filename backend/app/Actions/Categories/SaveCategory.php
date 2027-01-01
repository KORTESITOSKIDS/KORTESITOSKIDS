<?php

namespace App\Actions\Categories;

use App\Actions\Images\DeleteStoredImage;
use App\Actions\Images\StoreWebpImage;
use App\Models\Category;
use App\Models\User;
use App\Support\Cache\QueryCache;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Throwable;

class SaveCategory
{
    public function __construct(private StoreWebpImage $storeImage, private DeleteStoredImage $deleteImage, private QueryCache $cache) {}

    public function handle(User $editor, array $data, ?Category $category, ?UploadedFile $image, bool $removeImage): Category
    {
        $newPath = $image ? $this->storeImage->handle($image, 'categories', 800) : null;

        try {
            [$saved, $oldPath] = retry(2, fn () => DB::transaction(function () use ($editor, $data, $category, $newPath, $removeImage) {
                $saved = $category ? Category::query()->lockForUpdate()->findOrFail($category->id) : new Category;
                $saved->fill($data);
                $saved->editor()->associate($editor);

                if (! $saved->exists || $this->baseSlug($saved->name) !== $this->baseSlug($saved->getOriginal('name'))) {
                    $saved->slug = $this->newSlug($saved);
                }

                $oldPath = null;
                if ($newPath !== null || $removeImage) {
                    $oldPath = $saved->image_path;
                    $saved->image_path = $newPath;
                }

                $saved->save();
                $this->cache->invalidate(QueryCache::SERVICES);
                $this->cache->invalidate(QueryCache::CATEGORIES);

                return [$saved, $oldPath];
            }), when: fn (Throwable $error) => $error instanceof UniqueConstraintViolationException);
        } catch (Throwable $error) {
            $this->deleteImage->handle($newPath);

            if ($error instanceof UniqueConstraintViolationException) {
                throw ValidationException::withMessages(['name' => 'Ya existe una categoría con ese nombre.']);
            }

            throw $error;
        }

        $this->deleteImage->handle($oldPath);

        return $saved;
    }

    private function newSlug(Category $category): string
    {
        $base = $this->baseSlug($category->name);
        $taken = Category::query()
            ->where('slug', $base)
            ->when($category->getKey(), fn ($query, string $id) => $query->whereKeyNot($id))
            ->exists();

        return $taken ? Str::limit($base, 83, '').'-'.Str::uuid() : $base;
    }

    private function baseSlug(string $name): string
    {
        return Str::limit(Str::slug($name), 120, '') ?: 'categoria';
    }
}
