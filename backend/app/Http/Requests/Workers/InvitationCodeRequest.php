<?php

namespace App\Http\Requests\Workers;

use Illuminate\Foundation\Http\FormRequest;

class InvitationCodeRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'code' => ['required', 'string', 'max:128'],
        ];
    }

    public function messages(): array
    {
        return [
            'code.*' => 'El enlace no es válido o ya se usó. Si ya creaste tu cuenta, inicia sesión.',
        ];
    }
}
