<?php

namespace App\Http\Requests\Categories;

use App\Models\Category;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\File;

class CategoryRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:100', $this->uniqueIgnoringCase(...)],
            'active' => ['required', 'boolean'],
            'image' => ['nullable', File::types(['jpg', 'jpeg', 'png', 'webp'])->max(10 * 1024)],
            'remove_image' => ['sometimes', 'boolean', Rule::prohibitedIf(fn () => $this->hasFile('image'))],
        ];
    }

    public function messages(): array
    {
        return [
            'name.required' => 'Escribe el nombre de la categoría.',
            'image.uploaded' => 'No pudimos subir la imagen. Debe pesar máximo 10 MB.',
            'image.mimes' => 'Sube una imagen JPG, PNG o WebP.',
            'image.max' => 'La imagen pesa más de 10 MB. Elige una más liviana.',
        ];
    }

    private function uniqueIgnoringCase(string $attribute, mixed $value, Closure $fail): void
    {
        $taken = is_string($value) && Category::query()
            ->whereRaw('LOWER(name) = ?', [mb_strtolower($value)])
            ->when($this->route('category'), fn ($query, Category $category) => $query->whereKeyNot($category->getKey()))
            ->exists();

        if ($taken) {
            $fail('Ya existe una categoría con ese nombre.');
        }
    }
}
