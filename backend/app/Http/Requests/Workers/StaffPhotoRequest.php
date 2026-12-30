<?php

namespace App\Http\Requests\Workers;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\File;

class StaffPhotoRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'image' => ['required', File::types(['jpg', 'jpeg', 'png', 'webp'])->max(10 * 1024)],
        ];
    }

    public function messages(): array
    {
        return [
            'image.required' => 'Elige una foto.',
            'image.uploaded' => 'No pudimos subir la foto. Debe pesar máximo 10 MB.',
            'image.mimes' => 'Sube una foto JPG, PNG o WebP.',
            'image.max' => 'La foto pesa más de 10 MB. Elige una más liviana.',
        ];
    }
}
