<?php

namespace App\Http\Requests\Auth;

use App\Enums\Role;
use App\Rules\PhoneNumber;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateAccountRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            // The team's name is changed by an admin, from «Equipo».
            'name' => $this->user()->role === Role::Client ? ['required', 'string', 'max:255'] : ['exclude'],
            'phone_country_id' => ['required', 'integer', Rule::exists('countries', 'id')->where('active', true)],
            'phone' => ['required', 'string', new PhoneNumber($this->input('phone_country_id'))],
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['phone' => preg_replace('/[\s().-]/', '', (string) $this->input('phone'))]);
    }
}
