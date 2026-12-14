<?php

namespace App\Http\Requests\Categories;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\File;

class CategoryRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:100', Rule::unique('categories')->ignore($this->route('category'))],
            'active' => ['required', 'boolean'],
            'image' => ['nullable', File::types(['jpg', 'jpeg', 'png', 'webp'])->max(10 * 1024)],
            'remove_image' => ['sometimes', 'boolean', Rule::prohibitedIf(fn () => $this->hasFile('image'))],
        ];
    }

    public function messages(): array
    {
        return [
            'name.required' => 'Escribe el nombre de la categoría.',
            'name.unique' => 'Ya existe una categoría con ese nombre.',
            'image.mimes' => 'Sube una imagen JPG, PNG o WebP.',
            'image.max' => 'La imagen pesa más de 10 MB. Elige una más liviana.',
        ];
    }
}
