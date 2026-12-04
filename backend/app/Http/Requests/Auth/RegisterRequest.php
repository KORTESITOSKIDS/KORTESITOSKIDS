<?php

namespace App\Http\Requests\Auth;

use App\Enums\Role;
use App\Rules\PhoneNumber;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class RegisterRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => [
                'required', 'string', 'email', 'max:255',
                Rule::unique('users', 'email')->where(
                    fn ($query) => $query->whereNotNull('email_verified_at')->orWhere('role', '!=', Role::Client->value),
                ),
            ],
            'phone_country_id' => ['required', 'integer', Rule::exists('countries', 'id')->where('active', true)],
            'phone' => ['required', 'string', new PhoneNumber($this->input('phone_country_id'))],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
            'terms' => ['accepted'],
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'email' => mb_strtolower(trim((string) $this->input('email'))),
            'phone' => preg_replace('/[\s().-]/', '', (string) $this->input('phone')),
        ]);
    }
}
