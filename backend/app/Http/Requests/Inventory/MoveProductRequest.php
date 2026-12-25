<?php

namespace App\Http\Requests\Inventory;

use Illuminate\Foundation\Http\FormRequest;

// Where the product goes, and what the screen saw, so a change made meanwhile is not overwritten.
class MoveProductRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'category' => ['required', 'string', 'max:60'],
            'expected_category' => ['required', 'string', 'max:60'],
            'expected_updated_at' => ['present', 'nullable', 'date_format:Y-m-d\TH:i:s.u\Z'],
        ];
    }

    public function messages(): array
    {
        return [
            'category.required' => 'Elige la categoría de destino.',
        ];
    }
}
