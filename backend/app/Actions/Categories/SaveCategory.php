<?php

namespace App\Actions\Categories;

use App\Actions\Images\DeleteStoredImage;
use App\Actions\Images\StoreWebpImage;
use App\Models\Category;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Throwable;

class SaveCategory
{
    public function __construct(private StoreWebpImage $storeImage, private DeleteStoredImage $deleteImage) {}

    public function handle(User $editor, array $data, ?Category $category, ?UploadedFile $image, bool $removeImage): Category
    {
        $newPath = $image ? $this->storeImage->handle($image, 'categories', 800) : null;

        try {
            [$saved, $oldPath] = retry(2, fn () => DB::transaction(function () use ($editor, $data, $category, $newPath, $removeImage) {
                $saved = $category ? Category::query()->lockForUpdate()->findOrFail($category->id) : new Category;
                $saved->fill($data);
                $saved->editor()->associate($editor);

                if (! $saved->exists) {
                    $saved->slug = $this->newSlug($saved->name);
                }

                $oldPath = null;
                if ($newPath !== null || $removeImage) {
                    $oldPath = $saved->image_path;
                    $saved->image_path = $newPath;
                }

                $saved->save();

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

    private function newSlug(string $name): string
    {
        $base = Str::limit(Str::slug($name), 120, '') ?: 'categoria';

        return Category::query()->where('slug', $base)->exists()
            ? Str::limit($base, 83, '').'-'.Str::uuid()
            : $base;
    }
}
