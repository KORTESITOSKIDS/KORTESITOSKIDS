<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Storage;

// What a visitor may see of a category; the panel uses CategoryResource.
class CategoryCatalogResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'name' => $this->name,
            'slug' => $this->slug,
            'image_url' => $this->image_path ? Storage::disk('s3')->url($this->image_path) : null,
        ];
    }
}
