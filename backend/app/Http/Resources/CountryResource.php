<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CountryResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'iso_code' => $this->iso_code,
            'dial_code' => $this->dial_code,
            'min_digits' => $this->min_digits,
            'max_digits' => $this->max_digits,
        ];
    }
}
