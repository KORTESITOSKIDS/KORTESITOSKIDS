<?php

namespace App\Models;

use App\Enums\MovementType;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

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
            'product_snapshot' => 'array',
            'moved_on' => 'date:Y-m-d',
        ];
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
