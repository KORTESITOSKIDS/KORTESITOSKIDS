<?php

namespace App\Http\Requests\Business;

use App\Rules\HalfHourTime;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class BusinessHoursRequest extends FormRequest
{
    private const DAY_NAMES = [1 => 'lunes', 2 => 'martes', 3 => 'miércoles', 4 => 'jueves', 5 => 'viernes', 6 => 'sábado', 7 => 'domingo'];

    public function rules(): array
    {
        return [
            'hours' => ['required', 'array', 'size:7'],
            'hours.*' => ['required', 'array:weekday,opens_at,closes_at'],
            'hours.*.weekday' => ['required', 'integer', 'between:1,7', 'distinct'],
            'hours.*.opens_at' => ['present', 'nullable', new HalfHourTime],
            'hours.*.closes_at' => ['present', 'nullable', new HalfHourTime],
            'expected_updated_at' => ['required', 'date'],
        ];
    }

    public function messages(): array
    {
        return [
            'hours.required' => 'Envía los 7 días de la semana.',
            'hours.array' => 'Envía los 7 días de la semana.',
            'hours.size' => 'Envía los 7 días de la semana.',
            'hours.*.required' => 'Envía los 7 días de la semana.',
            'hours.*.array' => 'Envía los 7 días de la semana.',
            'hours.*.weekday.*' => 'Cada día de la semana va una sola vez.',
            'hours.*.opens_at.present' => 'Falta la hora de apertura.',
            'hours.*.closes_at.present' => 'Falta la hora de cierre.',
            'expected_updated_at.required' => 'Recarga la página para ver el horario actual.',
            'expected_updated_at.date' => 'Recarga la página para ver el horario actual.',
        ];
    }

    // Each day is closed (no hours) or has both, and closes after it opens.
    public function after(): array
    {
        return [function (Validator $validator) {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }

            foreach ($this->input('hours') as $index => $day) {
                $name = self::DAY_NAMES[$day['weekday']];
                $opensAt = $day['opens_at'] ?? null;
                $closesAt = $day['closes_at'] ?? null;

                if (($opensAt === null) !== ($closesAt === null)) {
                    $field = $opensAt === null ? 'opens_at' : 'closes_at';
                    $validator->errors()->add("hours.{$index}.{$field}", "Revisa el {$name}: elige la hora de apertura y la de cierre, o márcalo como cerrado.");
                } elseif ($opensAt !== null && $closesAt <= $opensAt) {
                    $validator->errors()->add("hours.{$index}.closes_at", "Revisa el {$name}: la hora de cierre debe ser después de la de apertura.");
                }
            }
        }];
    }
}
