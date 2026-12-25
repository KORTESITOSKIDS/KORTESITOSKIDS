<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

#[Fillable(['category_id', 'name', 'description', 'price', 'duration_min', 'active', 'featured'])]
class Service extends Model
{
    use HasUuids;

    protected $attributes = ['featured' => false, 'version' => 1];

    protected function casts(): array
    {
        return ['price' => 'integer', 'duration_min' => 'integer', 'active' => 'boolean', 'featured' => 'boolean', 'version' => 'integer'];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function workers(): BelongsToMany
    {
        return $this->belongsToMany(Worker::class)->withPivot('updated_by', 'updated_at');
    }

    public function editor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    #[Scope]
    protected function alphabetical(Builder $query): void
    {
        $query->orderByRaw('LOWER(name)')->orderBy('id');
    }

    #[Scope]
    protected function filtered(Builder $query, array $filters): void
    {
        $query
            ->when($filters['search'] ?? null, function (Builder $query, string $search) {
                $term = '%'.addcslashes(mb_strtolower($search), '\\%_').'%';
                $query->where(fn (Builder $query) => $query
                    ->whereRaw("LOWER(name) LIKE ? ESCAPE '\\'", [$term])
                    ->orWhereRaw("LOWER(reference) LIKE ? ESCAPE '\\'", [$term]));
            })
            ->when($filters['status'] ?? null, fn (Builder $query, string $status) => match ($status) {
                'visible' => $query->where('active', true),
                'hidden' => $query->where('active', false),
                'featured' => $query->where('featured', true),
            })
            ->when(! empty($filters['uncategorized']), fn (Builder $query) => $query->whereNull('category_id'))
            ->when(empty($filters['uncategorized']) ? ($filters['category'] ?? null) : null, fn (Builder $query, string $slug) => $query
                ->whereHas('category', fn (Builder $category) => $category->where('slug', $slug)));
    }
}
