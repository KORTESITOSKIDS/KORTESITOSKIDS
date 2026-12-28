<?php

namespace App\Http\Requests\Inventory;

use App\Enums\MovementType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class MovementRequest extends FormRequest
{
    public function rules(): array
    {
        $integer = $this->isJson() ? 'integer:strict' : 'integer';
        $adjustment = $this->input('type') === MovementType::Adjustment->value;
        $today = now(config('app.business_timezone'))->toDateString();

        return [
            'type' => ['required', Rule::enum(MovementType::class)],
            'quantity' => ['bail', 'required', $integer, 'between:'.($adjustment ? 0 : 1).',1000000'],
            'unit_cost' => ['bail', Rule::requiredIf(fn () => $this->input('type') === MovementType::Entry->value), 'nullable', $integer, 'between:0,2147483647'],
            'reason' => ['required', 'string', 'max:255'],
            'moved_on' => ['bail', 'required', 'date_format:Y-m-d', 'before_or_equal:'.$today],
            'request_key' => ['bail', 'required', 'uuid'],
        ];
    }

    public function messages(): array
    {
        return [
            'type.required' => 'Elige el tipo de movimiento.',
            'type.enum' => 'Elige un tipo de movimiento válido.',
            'quantity.required' => 'Escribe la cantidad.',
            'quantity.integer' => 'La cantidad va en unidades enteras.',
            'quantity.between' => 'Escribe una cantidad entre 1 y 1.000.000 unidades.',
            'unit_cost.required' => 'Escribe cuánto costó cada unidad.',
            'unit_cost.integer' => 'Escribe el costo en pesos enteros.',
            'reason.required' => 'Escribe el motivo del movimiento.',
            'reason.max' => 'El motivo puede tener hasta 255 caracteres.',
            'moved_on.required' => 'Elige la fecha del movimiento.',
            'moved_on.date_format' => 'Elige una fecha válida.',
            'moved_on.before_or_equal' => 'La fecha no puede ser posterior a hoy.',
            'request_key.required' => 'Vuelve a abrir la ventana para registrar el movimiento.',
            'request_key.uuid' => 'Vuelve a abrir la ventana para registrar el movimiento.',
        ];
    }
}
