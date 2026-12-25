<?php

namespace App\Http\Requests\Services;

use Illuminate\Foundation\Http\FormRequest;

class ListServicesRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'page' => ['sometimes', 'required', 'integer', 'between:1,2147483647'],
            'search' => ['nullable', 'string', 'max:120'],
            'status' => ['nullable', 'string', 'in:visible,hidden,featured'],
            'category' => ['nullable', 'string', 'max:120'],
            'uncategorized' => ['sometimes', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'search.max' => 'La búsqueda admite máximo 120 caracteres.',
            'status.in' => 'El filtro de estado no es válido.',
            'category.max' => 'La categoría seleccionada no es válida.',
            'uncategorized.boolean' => 'El filtro de categoría no es válido.',
        ];
    }
}
