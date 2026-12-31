<?php

namespace App\Http\Requests\Workers;

use App\Enums\Weekday;
use App\Rules\HalfHourTime;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class WorkerShiftsRequest extends FormRequest
{
    private const MAX_PER_DAY = 6;

    public function rules(): array
    {
        return [
            'shifts' => ['present', 'array', 'list', 'max:'.(self::MAX_PER_DAY * 7)],
            'shifts.*' => ['required', 'array:weekday,starts_at,ends_at'],
            'shifts.*.weekday' => ['required', 'integer', 'between:1,7'],
            'shifts.*.starts_at' => ['required', new HalfHourTime],
            'shifts.*.ends_at' => ['required', new HalfHourTime],
            'expected_updated_at' => ['present', 'nullable', 'date'],
        ];
    }

    public function messages(): array
    {
        return [
            'shifts.present' => 'Envía las franjas de la semana.',
            'shifts.array' => 'Envía las franjas de la semana.',
            'shifts.list' => 'Envía las franjas de la semana.',
            'shifts.max' => 'Puedes marcar hasta 6 franjas por día.',
            'shifts.*.required' => 'Envía cada franja con su día, su hora de inicio y su hora de fin.',
            'shifts.*.array' => 'Envía cada franja con su día, su hora de inicio y su hora de fin.',
            'shifts.*.weekday.*' => 'Elige un día de lunes a domingo.',
            'shifts.*.starts_at.required' => 'Falta la hora de inicio.',
            'shifts.*.ends_at.required' => 'Falta la hora de fin.',
            'expected_updated_at.present' => 'Recarga la página para ver el horario actual.',
            'expected_updated_at.date' => 'Recarga la página para ver el horario actual.',
        ];
    }

    // Per day: up to six shifts, each ends after it starts, and none overlaps or touches the next one.
    public function after(): array
    {
        return [function (Validator $validator) {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }

            $days = collect($this->input('shifts'))
                ->map(fn (array $shift, int $index) => [...$shift, 'index' => $index])
                ->groupBy(fn (array $shift) => (int) $shift['weekday']);

            foreach ($days as $weekday => $shifts) {
                $this->checkDay($validator, Weekday::from($weekday)->label(), $shifts->sortBy('starts_at')->values()->all());
            }
        }];
    }

    private function checkDay(Validator $validator, string $name, array $shifts): void
    {
        if (count($shifts) > self::MAX_PER_DAY) {
            $validator->errors()->add("shifts.{$shifts[self::MAX_PER_DAY]['index']}.weekday", 'Puedes marcar hasta 6 franjas por día.');

            return;
        }

        foreach ($shifts as $position => $shift) {
            if ($shift['ends_at'] <= $shift['starts_at']) {
                $validator->errors()->add("shifts.{$shift['index']}.ends_at", "Revisa el {$name}: cada franja debe terminar después de empezar.");

                return;
            }

            if ($position > 0 && $shift['starts_at'] <= $shifts[$position - 1]['ends_at']) {
                $validator->errors()->add("shifts.{$shift['index']}.starts_at", "Revisa el {$name}: las franjas no pueden cruzarse ni quedar pegadas. Si van seguidas, únelas en una sola.");

                return;
            }
        }
    }
}
