<?php

namespace App\Http\Requests\Inventory;

use Illuminate\Foundation\Http\FormRequest;

class ReversalRequest extends FormRequest
{
    public function rules(): array
    {
        return ['reason' => ['required', 'string', 'max:200']];
    }

    public function messages(): array
    {
        return [
            'reason.required' => 'Escribe por qué anulas el movimiento.',
            'reason.string' => 'Escribe por qué anulas el movimiento.',
            'reason.max' => 'El motivo puede tener hasta 200 caracteres.',
        ];
    }
}
