<?php

namespace App\Http\Requests\Services;

use Illuminate\Foundation\Http\FormRequest;

class MoveServiceRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'category_id' => ['present', 'nullable', 'uuid'],
            'expected_category_id' => ['present', 'nullable', 'uuid'],
            'expected_version' => ['required', 'integer:strict', 'between:1,2147483647'],
        ];
    }

    public function messages(): array
    {
        return [
            'expected_version.required' => 'Actualiza el tablero para consultar la versión del servicio.',
            'expected_version.integer' => 'La versión del servicio no es válida.',
            'expected_version.between' => 'La versión del servicio no es válida.',
        ];
    }
}
