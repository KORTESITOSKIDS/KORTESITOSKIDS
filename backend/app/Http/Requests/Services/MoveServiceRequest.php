<?php

namespace App\Http\Requests\Services;

use Illuminate\Foundation\Http\FormRequest;

class MoveServiceRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'category_id' => ['present', 'nullable', 'uuid'],
            'expected_category_id' => ['present', 'nullable', 'uuid'],
            'expected_updated_at' => ['present', 'nullable', 'date_format:Y-m-d\TH:i:s.u\Z'],
        ];
    }
}
