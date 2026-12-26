<?php

namespace App\Rules;

use App\Models\Country;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

class PhoneNumber implements ValidationRule
{
    // The field defaults to the WhatsApp, the phone that clients and staff sign up with.
    public function __construct(private readonly mixed $countryId, private readonly string $field = 'WhatsApp') {}

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $country = is_numeric($this->countryId) ? Country::query()->active()->find($this->countryId) : null;

        // The country field reports its own error.
        if (! $country) {
            return;
        }

        $number = (string) $value;

        if (! ctype_digit($number)) {
            $fail("Escribe solo los números del {$this->field}.");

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
