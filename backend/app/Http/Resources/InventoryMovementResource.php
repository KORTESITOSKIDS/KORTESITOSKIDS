<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class InventoryMovementResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'type' => $this->type->value,
            'quantity' => $this->quantity,
            'unit_cost' => $this->unit_cost,
            'unit_price' => $this->unit_price,
            'stock_after' => $this->stock_after,
            'reason' => $this->reason,
            'moved_on' => $this->moved_on->toDateString(),
            'product' => $this->product_snapshot,
            'is_reversal' => $this->reverses_id !== null,
            'reversed' => (bool) ($this->reversal_exists ?? false),
            'created_by' => $this->whenLoaded('author', fn ($author) => $author?->name),
            'created_at' => $this->created_at?->toJSON(),
        ];
    }
}
