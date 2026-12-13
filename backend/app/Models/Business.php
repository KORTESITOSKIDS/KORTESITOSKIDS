<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'address', 'latitude', 'longitude', 'google_place_id', 'hours', 'phone',
    'whatsapp_country_id', 'whatsapp', 'instagram_url', 'tiktok_url', 'facebook_url', 'description', 'mission', 'vision', 'is_visible',
])]
class Business extends Model
{
    protected function casts(): array
    {
        return [
            'latitude' => 'float',
            'longitude' => 'float',
            'is_visible' => 'boolean',
        ];
    }

    // The table holds a single row, created by its migration.
    public static function current(): self
    {
        return static::query()->firstOrFail();
    }

    public function whatsappCountry(): BelongsTo
    {
        return $this->belongsTo(Country::class, 'whatsapp_country_id');
    }

    public function editor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }
}
