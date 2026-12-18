<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Storage;

class CategoryResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'slug' => $this->slug,
            'active' => $this->active,
            'image_url' => $this->image_path ? Storage::disk('s3')->url($this->image_path) : null,
            'updated_by' => $this->whenLoaded('editor', fn ($editor) => $editor->name),
            'updated_by_email' => $this->whenLoaded('editor', fn ($editor) => $editor->email),
            'updated_at' => $this->when($this->relationLoaded('editor'), fn () => $this->updated_at?->toJSON()),
        ];
    }
}
