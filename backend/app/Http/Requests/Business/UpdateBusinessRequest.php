<?php

namespace App\Http\Requests\Business;

use Illuminate\Foundation\Http\FormRequest;

class UpdateBusinessRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'address' => ['required', 'string', 'max:255'],
            'latitude' => ['required', 'numeric', 'between:-90,90'],
            'longitude' => ['required', 'numeric', 'between:-180,180'],
            'google_place_id' => ['nullable', 'string', 'max:255'],
            'hours' => ['required', 'string', 'max:500'],
            'phone' => ['required', 'string', 'max:20'],
            'whatsapp' => ['required', 'digits_between:8,15'],
            'instagram' => ['nullable', 'string', 'max:50', 'regex:/^[A-Za-z0-9._]+$/'],
            'tiktok' => ['nullable', 'string', 'max:50', 'regex:/^[A-Za-z0-9._]+$/'],
            'facebook_url' => ['nullable', 'string', 'max:255', 'url:https', 'regex:#^https://(www\.|m\.)?facebook\.com/.+#'],
            'description' => ['required', 'string', 'max:2000'],
            'mission' => ['required', 'string', 'max:2000'],
            'vision' => ['required', 'string', 'max:2000'],
            'assets' => ['required', 'boolean'],
        ];
    }

    // Business-specific names: the shared "phone" attribute means the client's WhatsApp.
    public function attributes(): array
    {
        return [
            'address' => 'la dirección',
            'latitude' => 'la latitud',
            'longitude' => 'la longitud',
            'google_place_id' => 'el identificador de Google Maps',
            'hours' => 'el horario',
            'phone' => 'el teléfono',
            'whatsapp' => 'el WhatsApp',
            'instagram' => 'el usuario de Instagram',
            'tiktok' => 'el usuario de TikTok',
            'facebook_url' => 'la página de Facebook',
            'description' => 'la descripción',
            'mission' => 'la misión',
            'vision' => 'la visión',
            'assets' => 'la visibilidad',
        ];
    }

    public function messages(): array
    {
        return [
            'whatsapp.digits_between' => 'Escribe el WhatsApp con el indicativo del país, solo números (por ejemplo 573001234567).',
            'instagram.regex' => 'Escribe solo el usuario de Instagram, sin espacios ni enlaces.',
            'tiktok.regex' => 'Escribe solo el usuario de TikTok, sin espacios ni enlaces.',
            'facebook_url.url' => 'Escribe la dirección completa de la página de Facebook, que empiece por https://www.facebook.com/.',
            'facebook_url.regex' => 'Escribe la dirección completa de la página de Facebook, que empiece por https://www.facebook.com/.',
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'whatsapp' => preg_replace('/\D/', '', (string) $this->input('whatsapp')),
            'instagram' => ltrim(trim((string) $this->input('instagram')), '@') ?: null,
            'tiktok' => ltrim(trim((string) $this->input('tiktok')), '@') ?: null,
            'facebook_url' => trim((string) $this->input('facebook_url')) ?: null,
            'google_place_id' => trim((string) $this->input('google_place_id')) ?: null,
        ]);
    }
}
