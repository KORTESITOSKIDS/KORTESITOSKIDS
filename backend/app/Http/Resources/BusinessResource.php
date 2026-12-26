<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class BusinessResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'address' => $this->address,
            'latitude' => $this->latitude,
            'longitude' => $this->longitude,
            'google_place_id' => $this->google_place_id,
            'hours' => BusinessHourResource::collection($this->whenLoaded('hours')),
            'hours_updated_at' => $this->whenLoaded('hours', fn () => $this->hoursVersion()),
            'special_dates' => SpecialDateResource::collection($this->whenLoaded('specialDates')),
            'phone' => [
                'country_id' => $this->phone_country_id,
                'iso_code' => $this->phoneCountry->iso_code,
                'dial_code' => $this->phoneCountry->dial_code,
                'number' => $this->phone,
            ],
            'phone_url' => 'tel:'.$this->phoneCountry->dial_code.$this->phone,
            'whatsapp' => [
                'country_id' => $this->whatsapp_country_id,
                'iso_code' => $this->whatsappCountry->iso_code,
                'dial_code' => $this->whatsappCountry->dial_code,
                'number' => $this->whatsapp,
            ],
            'whatsapp_url' => 'https://wa.me/'.ltrim($this->whatsappCountry->dial_code, '+').$this->whatsapp,
            'instagram_url' => $this->instagram_url,
            'tiktok_url' => $this->tiktok_url,
            'facebook_url' => $this->facebook_url,
            'description' => $this->description,
            'mission' => $this->mission,
            'vision' => $this->vision,
            'is_visible' => $this->is_visible,
        ];
    }
}
