<?php

namespace App\Http\Requests\Auth;

use App\Rules\AvailableEmail;
use Illuminate\Foundation\Http\FormRequest;

class EmailCheckRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'email' => ['required', 'string', 'email', 'max:255', new AvailableEmail],
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['email' => mb_strtolower(trim((string) $this->input('email')))]);
    }
}
