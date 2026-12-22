<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Storage;

// What a visitor may see of a service; the panel uses ServiceResource.
class ServiceCatalogResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'name' => $this->name,
            'slug' => $this->slug,
            'category_slug' => $this->category_slug,
            'description' => $this->description,
            'price' => $this->price,
            'duration_min' => $this->duration_min,
            'featured' => $this->featured,
            'image_url' => $this->image_path ? Storage::disk('s3')->url($this->image_path) : null,
            'video_url' => $this->video_path ? Storage::disk('s3')->url($this->video_path) : null,
        ];
    }
}
