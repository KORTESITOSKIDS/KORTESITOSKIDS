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
}
