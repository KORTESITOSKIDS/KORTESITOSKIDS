<?php

namespace App\Http\Requests\Services;

use App\Actions\Videos\StoreVideo;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\File;

class ServiceRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        $workerIds = $this->input('worker_ids');

        // Multipart supports a JSON array so a photo can be saved with an empty worker list.
        if ($this->isJson() || ! is_string($workerIds)) {
            return;
        }

        $decoded = json_decode($workerIds, depth: 4);
        if (is_array($decoded)) {
            $this->merge(['worker_ids' => $decoded]);
        }
    }

    public function rules(): array
    {
        $integer = $this->isJson() ? 'integer:strict' : 'integer';

        return [
            'name' => ['required', 'string', 'max:100'],
            'description' => [Rule::requiredIf(fn () => $this->boolean('active')), 'nullable', 'string', 'max:500'],
            'price' => ['bail', 'required', $integer, 'between:1,2147483647'],
            'duration_min' => ['bail', 'required', $integer, Rule::in([30, 60, 90, 120])],
            'active' => ['required', 'boolean'],
            'featured' => ['sometimes', 'boolean'],
            'category_slug' => ['bail', 'nullable', 'string', 'max:120', Rule::exists('categories', 'slug')],
            'image' => ['bail', 'nullable', 'extensions:jpg,jpeg,png,webp', File::types(['jpg', 'jpeg', 'png', 'webp'])->max(10 * 1024)],
            'remove_image' => ['sometimes', 'boolean', Rule::prohibitedIf(fn () => $this->hasFile('image') && $this->boolean('remove_image'))],
            'video' => ['bail', 'nullable', 'file', 'extensions:mp4', 'mimetypes:video/mp4', 'max:'.StoreVideo::MAX_UPLOAD_KB],
            'remove_video' => ['sometimes', 'boolean', Rule::prohibitedIf(fn () => $this->hasFile('video') && $this->boolean('remove_video'))],
            'worker_ids' => ['sometimes', 'array', 'list'],
            'worker_ids.*' => ['required', 'uuid', 'distinct:ignore_case'],
            'expected_version' => $this->route('service') ? ['bail', 'required', $integer, 'between:1,2147483647'] : ['exclude'],
        ];
    }

    public function messages(): array
    {
        return [
            'name.required' => 'Escribe el nombre del servicio.',
            'description.required' => 'Escribe una descripción para activar el servicio.',
            'description.max' => 'La descripción admite máximo 500 caracteres.',
            'price.integer' => 'Ingresa el precio en pesos colombianos enteros.',
            'price.between' => 'Ingresa un precio entre 1 y 2.147.483.647 pesos.',
            'duration_min.in' => 'Elige una duración de 30, 60, 90 o 120 minutos.',
            'featured.boolean' => 'Indica si deseas destacar el servicio en el inicio.',
            'category_slug.exists' => 'La categoría seleccionada ya no está disponible.',
            'image.mimes' => 'Sube una imagen JPG, PNG o WebP.',
            'image.extensions' => 'Sube una imagen JPG, PNG o WebP.',
            'image.max' => 'La imagen pesa más de 10 MB. Elige una más liviana.',
            'remove_image.prohibited' => 'Elige entre quitar la foto o reemplazarla.',
            'video.file' => 'Sube un archivo de video MP4 válido.',
            'video.extensions' => 'El video debe tener formato MP4.',
            'video.mimetypes' => 'El archivo debe contener un video MP4 válido.',
            'video.max' => 'El video pesa más de 10 MB. Elige uno más liviano.',
            'video.uploaded' => 'No pudimos subir el video. Debe pesar máximo 10 MB.',
            'remove_video.prohibited' => 'Elige entre quitar el video o reemplazarlo.',
            'worker_ids.*.uuid' => 'Selecciona perfiles válidos de trabajadores.',
            'worker_ids.*.distinct' => 'Selecciona cada trabajador una sola vez.',
            'expected_version.required' => 'Recarga la página para consultar la versión del servicio.',
            'expected_version.integer' => 'La versión del servicio no es válida.',
            'expected_version.between' => 'La versión del servicio no es válida.',
        ];
    }
}
