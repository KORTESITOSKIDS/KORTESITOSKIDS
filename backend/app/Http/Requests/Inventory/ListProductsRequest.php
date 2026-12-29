<?php

namespace App\Http\Requests\Inventory;

use Illuminate\Foundation\Http\FormRequest;

// Page, search and filter of the product list. Everything is optional.
class ListProductsRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'page' => ['sometimes', 'required', 'integer', 'between:1,2147483647'],
            'search' => ['nullable', 'string', 'max:120'],
            'filter' => ['nullable', 'string', 'in:sale,supply,low'],
        ];
    }

    // One message per field, whatever rule fails.
    public function messages(): array
    {
        return [
            'page' => 'Elige una página válida.',
            'search' => 'Escribe una búsqueda válida, de máximo 120 caracteres.',
            'filter' => 'Elige un filtro de productos válido.',
        ];
    }
}
