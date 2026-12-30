<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

// The hour lists of the panel: every 30 minutes, from 6:00 am to 10:00 pm.
class HalfHourTime implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $valid = is_string($value)
            && preg_match('/^([01]\d|2[0-3]):(00|30)$/', $value)
            && $value >= '06:00'
            && $value <= '22:00';

        if (! $valid) {
            $fail('Elige una hora de la lista: cada 30 minutos, de 6:00 am a 10:00 pm.');
        }
    }
}
