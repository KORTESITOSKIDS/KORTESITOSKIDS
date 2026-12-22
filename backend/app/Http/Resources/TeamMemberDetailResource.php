<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;

class TeamMemberDetailResource extends TeamMemberResource
{
    public function toArray(Request $request): array
    {
        return [
            ...parent::toArray($request),
            'phone' => $this->phone === null ? null : [
                'iso_code' => $this->phoneCountry?->iso_code,
                'dial_code' => $this->phoneCountry?->dial_code,
                'number' => $this->phone,
            ],
            'bio' => $this->worker?->bio,
            'services' => $this->worker?->services->sortBy('name')
                ->map(fn ($service) => ['slug' => $service->slug, 'name' => $service->name])->values() ?? [],
        ];
    }
}
