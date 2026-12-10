<?php

namespace App\Rules;

use App\Models\User;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

class AvailableEmail implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (User::query()->where('email', $value)->first()?->isRegistered()) {
            $fail('validation.unique')->translate();
        }
    }
}
