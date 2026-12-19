<?php

namespace App\Models;

use App\Enums\ProductType;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['name', 'type', 'purchase_price', 'sale_price', 'min_stock', 'active'])]
class Product extends Model
{
    use HasUuids;

    protected function casts(): array
    {
        return [
            'type' => ProductType::class,
            'purchase_price' => 'integer',
            'sale_price' => 'integer',
            'stock' => 'integer',
            'min_stock' => 'integer',
            'active' => 'boolean',
        ];
    }

    public function getRouteKeyName(): string
    {
        return 'sku';
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(ProductCategory::class, 'product_category_id');
    }

    public function editor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public function movements(): HasMany
    {
        return $this->hasMany(InventoryMovement::class);
    }

    // Kept in every movement, so old rows still show what was moved.
    public function snapshot(): array
    {
        return [
            'sku' => $this->sku,
            'name' => $this->name,
            'category' => $this->category?->name,
            'type' => $this->type->value,
        ];
    }

    public function isLow(): bool
    {
        return $this->stock < $this->min_stock;
    }

    #[Scope]
    protected function lowStock(Builder $query): void
    {
        $query->where('active', true)->whereColumn('stock', '<', 'min_stock');
    }

    #[Scope]
    protected function alphabetical(Builder $query): void
    {
        $query->orderByRaw('LOWER(name)')->orderBy('id');
    }
}
