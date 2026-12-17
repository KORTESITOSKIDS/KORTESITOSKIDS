<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

#[Fillable(['category_id', 'name', 'description', 'price', 'duration_min', 'active'])]
class Service extends Model
{
    use HasUuids;

    protected function casts(): array
    {
        return ['price' => 'integer', 'duration_min' => 'integer', 'active' => 'boolean'];
    }

    public function workers(): BelongsToMany
    {
        return $this->belongsToMany(Worker::class)->withPivot('updated_by', 'updated_at');
    }
}
