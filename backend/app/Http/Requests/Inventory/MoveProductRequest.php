<?php

namespace App\Http\Requests\Inventory;

use Illuminate\Foundation\Http\FormRequest;

// Where the product goes, and what the screen saw, so a change made meanwhile is not overwritten.
class MoveProductRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'category' => ['present', 'nullable', 'string', 'max:60'],
            'expected_category' => ['present', 'nullable', 'string', 'max:60'],
            'expected_version' => ['required', 'integer:strict', 'between:1,2147483647'],
        ];
    }

    public function messages(): array
    {
        return [
            'category.present' => 'Elige la categoría de destino.',
            'category' => 'Elige una categoría de destino válida.',
            'expected_category' => 'Vuelve a cargar la categoría actual del producto.',
            'expected_version.required' => 'Actualiza el tablero para consultar la versión del producto.',
            'expected_version.integer' => 'La versión del producto no es válida.',
            'expected_version.between' => 'La versión del producto no es válida.',
        ];
    }
}
