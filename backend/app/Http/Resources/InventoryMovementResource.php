<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Str;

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
            'stock_before' => $this->stock_after - $this->quantity,
            'stock_after' => $this->stock_after,
            'reason' => $this->reason,
            'moved_on' => $this->moved_on->toDateString(),
            'product' => $this->product_snapshot,
            'is_reversal' => $this->reverses_id !== null,
            'reversed' => (bool) ($this->reversal_exists ?? $this->reversal),
            // On a reversed row: why, when and who undid it.
            'reversal' => $this->whenLoaded('reversal', fn ($reversal) => $reversal ? [
                'id' => $reversal->id,
                'reason' => Str::chopStart($reversal->reason, 'Anulación: '),
                'created_at' => $reversal->created_at?->toJSON(),
                'created_by' => $reversal->author?->name,
            ] : null),
            // On a reversal: the movement it undoes.
            'reverses' => $this->whenLoaded('reversedMovement', fn ($original) => $original ? [
                'id' => $original->id,
                'type' => $original->type->value,
                'quantity' => $original->quantity,
                'moved_on' => $original->moved_on->toDateString(),
            ] : null),
            'created_by' => $this->whenLoaded('author', fn ($author) => $author?->name),
            'author' => $this->whenLoaded('author', fn ($author) => $author ? ['id' => $author->id, 'name' => $author->name, 'avatar' => $author->avatar] : null),
            'created_at' => $this->created_at?->toJSON(),
        ];
    }
}
