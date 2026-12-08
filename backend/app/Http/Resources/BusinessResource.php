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
            'hours' => $this->hours,
            'phone' => $this->phone,
            'whatsapp' => $this->whatsapp,
            'whatsapp_url' => "https://wa.me/{$this->whatsapp}",
            'instagram' => $this->instagram,
            'instagram_url' => $this->instagram ? "https://www.instagram.com/{$this->instagram}/" : null,
            'tiktok' => $this->tiktok,
            'tiktok_url' => $this->tiktok ? "https://www.tiktok.com/@{$this->tiktok}" : null,
            'facebook_url' => $this->facebook_url,
            'description' => $this->description,
            'mission' => $this->mission,
            'vision' => $this->vision,
            'assets' => $this->assets,
        ];
    }
}
