<?php

namespace App\Http\Requests\Inventory;

use App\Enums\MovementType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class MovementRequest extends FormRequest
{
    public const DAYS_BACK = 7;

    public function rules(): array
    {
        $integer = $this->isJson() ? 'integer:strict' : 'integer';
        $adjustment = $this->input('type') === MovementType::Adjustment->value;
        $today = now(config('app.business_timezone'));

        return [
            'type' => ['required', Rule::enum(MovementType::class)],
            'quantity' => ['bail', 'required', $integer, 'between:'.($adjustment ? 0 : 1).',1000000'],
            'unit_cost' => ['bail', Rule::requiredIf(fn () => $this->input('type') === MovementType::Entry->value), 'nullable', $integer, 'between:0,2147483647'],
            'reason' => ['required', 'string', 'max:255'],
            // Up to a week back: enough to register late a weekend's sales, without changing old months.
            'moved_on' => ['bail', 'required', 'date_format:Y-m-d', 'after_or_equal:'.$today->copy()->subDays(self::DAYS_BACK)->toDateString(), 'before_or_equal:'.$today->toDateString()],
            'request_key' => ['bail', 'required', 'uuid'],
        ];
    }

    public function messages(): array
    {
        // In an adjustment the quantity is the counted stock, so 0 is allowed.
        $adjustment = $this->input('type') === MovementType::Adjustment->value;

        return [
            'type.required' => 'Elige el tipo de movimiento.',
            'type.enum' => 'Elige un tipo de movimiento válido.',
            'quantity.required' => 'Escribe la cantidad.',
            'quantity.integer' => 'La cantidad va en unidades enteras.',
            'quantity.between' => $adjustment ? 'Escribe las unidades contadas, entre 0 y 1.000.000.' : 'Escribe una cantidad entre 1 y 1.000.000 unidades.',
            'unit_cost.required' => 'Escribe cuánto costó cada unidad.',
            'unit_cost.integer' => 'Escribe el costo en pesos enteros.',
            'unit_cost.between' => 'Escribe un costo por unidad entre $ 0 y $ 2.147.483.647.',
            'reason.required' => 'Escribe el motivo del movimiento.',
            'reason.string' => 'Escribe el motivo del movimiento.',
            'reason.max' => 'El motivo puede tener hasta 255 caracteres.',
            'moved_on.required' => 'Elige la fecha del movimiento.',
            'moved_on.date_format' => 'Elige una fecha válida.',
            'moved_on.after_or_equal' => 'La fecha puede ser de hasta '.self::DAYS_BACK.' días atrás.',
            'moved_on.before_or_equal' => 'La fecha no puede ser posterior a hoy.',
            'request_key.required' => 'Vuelve a abrir la ventana para registrar el movimiento.',
            'request_key.uuid' => 'Vuelve a abrir la ventana para registrar el movimiento.',
        ];
    }
}
