<?php

namespace App\Models;

use App\Enums\MovementType;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Arr;

// History rows are never edited: a mistake is undone with a mirror row (reverses_id).
class InventoryMovement extends Model
{
    use HasUuids;

    const UPDATED_AT = null;

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'type' => MovementType::class,
            'quantity' => 'integer',
            'unit_cost' => 'integer',
            'unit_price' => 'integer',
            'stock_after' => 'integer',
            'snapshot' => 'array',
            'moved_on' => 'date:Y-m-d',
        ];
    }

    // Saves the row with its snapshot: the movement, product, category and author as they were that day.
    public static function record(Product $product, User $author, array $attributes, ?self $reverses = null, ?int $purchasePriceBefore = null): self
    {
        $movement = new self([...$attributes, 'product_id' => $product->id, 'created_by' => $author->id, 'reverses_id' => $reverses?->id]);
        $movement->id = $movement->newUniqueId();
        $movement->created_at = $movement->freshTimestamp();
        // A reversal is counted where the original was, so it keeps the original product and category.
        $subject = $reverses ? Arr::only($reverses->snapshot, ['product', 'category']) : $product->snapshot();

        $movement->snapshot = [
            'movement' => [
                'id' => $movement->id,
                'type' => $movement->type->value,
                'quantity' => $movement->quantity,
                'unit_cost' => $movement->unit_cost,
                // A purchase keeps the price it replaced, so its reversal can bring it back.
                ...($purchasePriceBefore === null ? [] : ['purchase_price_before' => $purchasePriceBefore]),
                'unit_price' => $movement->unit_price,
                'stock_before' => $movement->stock_after - $movement->quantity,
                'stock_after' => $movement->stock_after,
                'reason' => $movement->reason,
                'moved_on' => $movement->moved_on->toDateString(),
                'created_at' => $movement->created_at->toJSON(),
                'reverses' => $reverses ? [
                    'id' => $reverses->id,
                    'type' => $reverses->type->value,
                    'quantity' => $reverses->quantity,
                    'moved_on' => $reverses->moved_on->toDateString(),
                ] : null,
            ],
            ...$subject,
            'author' => ['id' => $author->id, 'name' => $author->name, 'email' => $author->email],
        ];
        $movement->save();

        return $movement;
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function reversal(): HasOne
    {
        return $this->hasOne(self::class, 'reverses_id');
    }

    // The movement this row undoes.
    public function reversedMovement(): BelongsTo
    {
        return $this->belongsTo(self::class, 'reverses_id');
    }
}
