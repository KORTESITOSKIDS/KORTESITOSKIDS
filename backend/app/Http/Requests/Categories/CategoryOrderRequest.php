<?php

namespace App\Http\Requests\Categories;

use Illuminate\Foundation\Http\FormRequest;

class CategoryOrderRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'slugs' => ['required', 'array', 'max:500'],
            'slugs.*' => ['required', 'string', 'distinct'],
        ];
    }

    public function messages(): array
    {
        return [
            'slugs.required' => 'Envía el orden de las categorías.',
            'slugs.*.distinct' => 'Una categoría aparece dos veces en el orden.',
        ];
    }
}
