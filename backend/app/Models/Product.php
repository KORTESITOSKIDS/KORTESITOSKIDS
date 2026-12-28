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

    protected $attributes = ['version' => 1];

    protected function casts(): array
    {
        return [
            'type' => ProductType::class,
            'purchase_price' => 'integer',
            'sale_price' => 'integer',
            'stock' => 'integer',
            'min_stock' => 'integer',
            'active' => 'boolean',
            'version' => 'integer',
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

    // Kept in every movement, so old rows still show the product as it was that day.
    public function snapshot(): array
    {
        return [
            'product' => [
                'sku' => $this->sku,
                'name' => $this->name,
                'type' => $this->type->value,
                'purchase_price' => $this->purchase_price,
                'sale_price' => $this->sale_price,
                'min_stock' => $this->min_stock,
                'active' => $this->active,
            ],
            'category' => $this->category ? [
                'slug' => $this->category->slug,
                'name' => $this->category->name,
                'active' => $this->category->active,
            ] : null,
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
