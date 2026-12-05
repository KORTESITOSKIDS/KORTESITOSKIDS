<?php

namespace App\Rules;

use App\Enums\Role;
use App\Models\User;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

class AvailableEmail implements ValidationRule
{
    // An unverified client account can be registered again; verified or staff accounts cannot.
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $taken = User::query()
            ->where('email', $value)
            ->where(fn ($query) => $query->whereNotNull('email_verified_at')->orWhere('role', '!=', Role::Client->value))
            ->exists();

        if ($taken) {
            $fail('validation.unique')->translate();
        }
    }
}
