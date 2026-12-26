<?php

namespace App\Http\Requests\Business;

use App\Rules\HalfHourTime;
use App\Support\BusinessTime;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class SpecialDateRequest extends FormRequest
{
    public function rules(): array
    {
        $today = BusinessTime::today();

        return [
            'date' => ['required', 'date_format:Y-m-d', 'after_or_equal:'.$today->toDateString(), 'before_or_equal:'.$today->addYear()->toDateString()],
            'reason' => ['required', 'string', 'max:100'],
            'opens_at' => ['present', 'nullable', new HalfHourTime],
            'closes_at' => ['present', 'nullable', new HalfHourTime],
            'expected_updated_at' => $this->isMethod('PUT') ? ['required', 'date'] : ['exclude'],
        ];
    }

    public function messages(): array
    {
        return [
            'date.required' => 'Elige la fecha.',
            'date.date_format' => 'Elige una fecha válida.',
            'date.after_or_equal' => 'Elige una fecha desde hoy hasta dentro de un año.',
            'date.before_or_equal' => 'Elige una fecha desde hoy hasta dentro de un año.',
            'reason.required' => 'Escribe el motivo.',
            'reason.string' => 'Escribe el motivo.',
            'reason.max' => 'El motivo puede tener hasta 100 caracteres.',
            'opens_at.present' => 'Falta la hora de apertura.',
            'closes_at.present' => 'Falta la hora de cierre.',
            'expected_updated_at.required' => 'Recarga la página para ver el día especial actual.',
            'expected_updated_at.date' => 'Recarga la página para ver el día especial actual.',
        ];
    }

    // The day is closed (no hours) or has both, and closes after it opens.
    public function after(): array
    {
        return [function (Validator $validator) {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }

            $opensAt = $this->input('opens_at');
            $closesAt = $this->input('closes_at');

            if (($opensAt === null) !== ($closesAt === null)) {
                $validator->errors()->add($opensAt === null ? 'opens_at' : 'closes_at', 'Elige la hora de apertura y la de cierre, o márcalo como cerrado.');
            } elseif ($opensAt !== null && $closesAt <= $opensAt) {
                $validator->errors()->add('closes_at', 'La hora de cierre debe ser después de la de apertura.');
            }
        }];
    }
}
