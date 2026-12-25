<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

// The sku names the product in addresses; its id is shown as the serial.
class ProductResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'sku' => $this->sku,
            'serial' => $this->id,
            'name' => $this->name,
            'type' => $this->type->value,
            'category' => $this->whenLoaded('category', fn ($category) => ['slug' => $category->slug, 'name' => $category->name]),
            'purchase_price' => $this->purchase_price,
            'sale_price' => $this->sale_price,
            'stock' => $this->stock,
            'min_stock' => $this->min_stock,
            'low' => $this->active && $this->isLow(),
            'active' => $this->active,
            'updated_by' => $this->whenLoaded('editor', fn ($editor) => $editor?->name),
            'created_at' => $this->created_at?->toJSON(),
            'updated_at' => $this->updated_at?->toJSON(),
        ];
    }
}
