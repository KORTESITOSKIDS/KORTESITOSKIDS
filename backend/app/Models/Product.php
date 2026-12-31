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

    private const UNCATEGORIZED = 'Sin categoría';

    private const ACCENTS = ['á' => 'a', 'é' => 'e', 'í' => 'i', 'ó' => 'o', 'ú' => 'u', 'ü' => 'u', 'ñ' => 'n'];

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

    // Products to restock go first, then alphabetical.
    #[Scope]
    protected function restockFirst(Builder $query): void
    {
        $query->orderByRaw('CASE WHEN active AND stock < min_stock THEN 0 ELSE 1 END')->alphabetical();
    }

    // $filters: search by name, SKU or category, ignoring accents; filter sale, supply or low.
    #[Scope]
    protected function filtered(Builder $query, array $filters): void
    {
        $search = self::plain($filters['search'] ?? '');
        $query
            ->when($search !== '', function (Builder $query) use ($search) {
                $term = '%'.addcslashes($search, '\\%_').'%';
                $query->where(fn (Builder $query) => $query
                    ->whereRaw(self::plainColumn('products.name')." LIKE ? ESCAPE '\\'", [$term])
                    ->orWhereRaw("LOWER(products.sku) LIKE ? ESCAPE '\\'", [$term])
                    ->orWhereHas('category', fn (Builder $category) => $category
                        ->whereRaw(self::plainColumn('product_categories.name')." LIKE ? ESCAPE '\\'", [$term]))
                    ->when(str_contains(self::plain(self::UNCATEGORIZED), $search), fn (Builder $query) => $query
                        ->orWhereNull('products.product_category_id')));
            })
            ->when($filters['filter'] ?? null, fn (Builder $query, string $filter) => match ($filter) {
                'sale' => $query->where('type', ProductType::Sale),
                'supply' => $query->where('type', ProductType::Supply),
                'low' => $query->lowStock(),
            });
    }

    private static function plain(string $text): string
    {
        return strtr(mb_strtolower(trim($text)), self::ACCENTS);
    }

    // The same as plain(), in SQL that PostgreSQL and SQLite both run.
    private static function plainColumn(string $column): string
    {
        $sql = $column;
        foreach ([...self::ACCENTS, ...array_combine(array_map(mb_strtoupper(...), array_keys(self::ACCENTS)), self::ACCENTS)] as $from => $to) {
            $sql = "REPLACE({$sql}, '{$from}', '{$to}')";
        }

        return "LOWER({$sql})";
    }
}
