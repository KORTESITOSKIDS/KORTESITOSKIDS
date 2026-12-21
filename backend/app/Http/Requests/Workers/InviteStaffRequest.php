<?php

namespace App\Http\Requests\Workers;

use App\Enums\Role;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class InviteStaffRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255'],
            'role' => ['required', Rule::in([Role::Worker->value, Role::Admin->value])],
            'worker_type_id' => ['exclude_unless:role,worker', 'bail', 'required', 'uuid', Rule::exists('worker_types', 'id')->where('active', true)],
            'current_password' => ['exclude_unless:role,admin', 'required', 'string', 'current_password:web'],
        ];
    }

    public function messages(): array
    {
        return [
            'role.required' => 'Elige si será trabajador o administrador.',
            'role.in' => 'Elige si será trabajador o administrador.',
            'worker_type_id.required' => 'Elige el tipo de trabajador.',
            'worker_type_id.uuid' => 'Elige el tipo de trabajador.',
            'worker_type_id.exists' => 'Ese tipo de trabajador no está disponible.',
            'current_password.required' => 'Escribe tu contraseña para invitar a un administrador.',
            'current_password.current_password' => 'La contraseña no es correcta.',
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['email' => mb_strtolower(trim((string) $this->input('email')))]);
    }
}
