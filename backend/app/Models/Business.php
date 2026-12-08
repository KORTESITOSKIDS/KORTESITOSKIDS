<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'address', 'latitude', 'longitude', 'google_place_id', 'hours', 'phone',
    'whatsapp', 'instagram', 'tiktok', 'facebook_url', 'description', 'mission', 'vision', 'assets',
])]
class Business extends Model
{
    protected function casts(): array
    {
        return [
            'latitude' => 'float',
            'longitude' => 'float',
            'assets' => 'boolean',
        ];
    }

    // The table holds a single row, created by its migration.
    public static function current(): self
    {
        return static::query()->firstOrFail();
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
