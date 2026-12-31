<?php

namespace App\Http\Requests\Workers;

use Illuminate\Foundation\Http\FormRequest;

class TeamMemberStatusRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'active' => ['required', 'boolean'],
            'current_password' => ['required', 'string', 'current_password:web'],
        ];
    }

    public function messages(): array
    {
        $asked = 'Escribe tu contraseña para '.($this->boolean('active') ? 'reactivar' : 'desactivar').' una cuenta.';

        return [
            'active.*' => 'Elige si la cuenta queda activa o desactivada.',
            'current_password.required' => $asked,
            'current_password.string' => $asked,
        ];
    }
}
