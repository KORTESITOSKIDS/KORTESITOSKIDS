<?php

namespace App\Http\Requests\Workers;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateTeamMemberRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'worker_type_id' => ['sometimes', 'nullable', 'bail', 'uuid', Rule::exists('worker_types', 'id')],
            'bio' => ['sometimes', 'nullable', 'string', 'max:160'],
        ];
    }

    public function messages(): array
    {
        return [
            'worker_type_id.uuid' => 'Elige el tipo de trabajador.',
            'worker_type_id.exists' => 'Ese tipo de trabajador no está disponible.',
            'bio.max' => 'La descripción puede tener hasta 160 caracteres.',
        ];
    }
}
