<?php

namespace App\Http\Requests\Business;

use App\Rules\PhoneNumber;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateBusinessRequest extends FormRequest
{
    // Each social field only accepts a link to its own network.
    private const SOCIAL = [
        'instagram_url' => ['#^https://(www\.)?instagram\.com/.+#', 'del perfil de Instagram, que empiece por https://www.instagram.com/'],
        'tiktok_url' => ['#^https://(www\.|m\.)?tiktok\.com/@.+#', 'del perfil de TikTok, que empiece por https://www.tiktok.com/@'],
        'facebook_url' => ['#^https://(www\.|m\.)?facebook\.com/.+#', 'de la página de Facebook, que empiece por https://www.facebook.com/'],
    ];

    public function rules(): array
    {
        return [
            'address' => ['required', 'string', 'max:255'],
            'latitude' => ['required', 'numeric', 'between:-90,90'],
            'longitude' => ['required', 'numeric', 'between:-180,180'],
            // Only the identifier (ChIJ…): it shows the Google reviews and a pasted Maps link would break them.
            'google_place_id' => ['nullable', 'string', 'max:255', 'regex:/^[A-Za-z0-9_-]{10,}$/'],
            'phone_country_id' => ['required', 'integer', Rule::exists('countries', 'id')->where('active', true)],
            'phone' => ['required', 'string', new PhoneNumber($this->input('phone_country_id'), 'teléfono')],
            'whatsapp_country_id' => ['required', 'integer', Rule::exists('countries', 'id')->where('active', true)],
            'whatsapp' => ['required', 'string', new PhoneNumber($this->input('whatsapp_country_id'))],
            ...array_map(fn ($social) => ['nullable', 'string', 'max:255', 'url:https', "regex:{$social[0]}"], self::SOCIAL),
            'description' => ['required', 'string', 'max:2000'],
            'mission' => ['required', 'string', 'max:2000'],
            'vision' => ['required', 'string', 'max:2000'],
            'is_visible' => ['required', 'boolean'],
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
            'phone_country_id' => 'el país del teléfono',
            'phone' => 'el teléfono',
            'whatsapp_country_id' => 'el país del WhatsApp',
            'whatsapp' => 'el WhatsApp',
            'instagram_url' => 'el perfil de Instagram',
            'tiktok_url' => 'el perfil de TikTok',
            'facebook_url' => 'la página de Facebook',
            'description' => 'la descripción',
            'mission' => 'la misión',
            'vision' => 'la visión',
            'is_visible' => 'la visibilidad',
        ];
    }

    public function messages(): array
    {
        $messages = [
            'google_place_id.regex' => 'Pega solo el identificador de Google Maps (empieza por ChIJ…), no la dirección de Maps.',
            'phone_country_id.required' => 'Elige el país del teléfono.',
            'phone_country_id.integer' => 'Elige el país del teléfono.',
            'phone_country_id.exists' => 'Ese país no está disponible.',
            'whatsapp_country_id.required' => 'Elige el país del WhatsApp.',
            'whatsapp_country_id.integer' => 'Elige el país del WhatsApp.',
            'whatsapp_country_id.exists' => 'Ese país no está disponible.',
        ];

        foreach (self::SOCIAL as $field => [, $where]) {
            $messages["{$field}.url"] = $messages["{$field}.regex"] = "Escribe la dirección completa {$where}.";
        }

        return $messages;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'phone' => preg_replace('/[\s().-]/', '', (string) $this->input('phone')),
            'whatsapp' => preg_replace('/[\s().-]/', '', (string) $this->input('whatsapp')),
            // Instagram and TikTok links work without their tracking parameters.
            'instagram_url' => strtok(trim((string) $this->input('instagram_url')), '?#') ?: null,
            'tiktok_url' => strtok(trim((string) $this->input('tiktok_url')), '?#') ?: null,
            'facebook_url' => strtok(trim((string) $this->input('facebook_url')), '#') ?: null,
            'google_place_id' => trim((string) $this->input('google_place_id')) ?: null,
        ]);
    }
}
