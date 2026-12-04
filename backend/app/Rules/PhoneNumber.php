<?php

namespace App\Rules;

use App\Models\Country;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

class PhoneNumber implements ValidationRule
{
    public function __construct(private readonly mixed $countryId) {}

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $country = is_numeric($this->countryId) ? Country::query()->active()->find($this->countryId) : null;

        // The country field reports its own error.
        if (! $country) {
            return;
        }

        $number = (string) $value;

        if (! ctype_digit($number)) {
            $fail('Escribe solo los números del WhatsApp.');

            return;
        }

        $length = strlen($number);

        if ($length < $country->min_digits || $length > $country->max_digits) {
            $fail($country->min_digits === $country->max_digits
                ? "El número de {$country->name} tiene {$country->min_digits} dígitos."
                : "El número de {$country->name} tiene entre {$country->min_digits} y {$country->max_digits} dígitos.");
        }
    }
}
