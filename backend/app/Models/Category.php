<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Support\Facades\Schema;

#[Fillable(['name', 'active'])]
class Category extends Model
{
    use HasUuids;

    protected function casts(): array
    {
        return ['active' => 'boolean'];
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
    protected function publiclyVisible(Builder $query): void
    {
        $query->where('active', true)->when(Schema::hasTable('services'), fn (Builder $categories) => $categories->whereExists(
            fn (QueryBuilder $services) => $services->selectRaw('1')
                ->from('services')
                ->whereColumn('services.category_id', 'categories.id')
                ->where('services.active', true),
        ));
    }
}
