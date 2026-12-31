<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

// The id never leaves the server: the slug identifies the category.
class ProductCategoryResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'slug' => $this->slug,
            'name' => $this->name,
            'active' => (bool) $this->active,
            'products_count' => $this->whenCounted('products'),
            'updated_by' => $this->whenLoaded('editor', fn ($editor) => $editor?->name),
            'updated_at' => $this->updated_at?->toJSON(),
        ];
    }
}
