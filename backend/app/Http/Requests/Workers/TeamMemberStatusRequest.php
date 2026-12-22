<?php

namespace App\Http\Requests\Workers;

use Illuminate\Foundation\Http\FormRequest;

class TeamMemberStatusRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'active' => ['required', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'active.*' => 'Elige si la cuenta queda activa o desactivada.',
        ];
    }
}
