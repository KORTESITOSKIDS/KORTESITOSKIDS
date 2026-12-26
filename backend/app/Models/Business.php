<?php

namespace App\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'address', 'latitude', 'longitude', 'google_place_id', 'phone_country_id', 'phone',
    'whatsapp_country_id', 'whatsapp', 'instagram_url', 'tiktok_url', 'facebook_url', 'description', 'mission', 'vision', 'is_visible',
])]
class Business extends Model
{
    // The public sees each special date from this many days before.
    public const SPECIAL_DATES_AHEAD_DAYS = 30;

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

    // Today in the business's time zone, at midnight.
    public static function today(): CarbonImmutable
    {
        return now(config('app.business_timezone'))->startOfDay()->toImmutable();
    }

    public function phoneCountry(): BelongsTo
    {
        return $this->belongsTo(Country::class, 'phone_country_id');
    }

    public function whatsappCountry(): BelongsTo
    {
        return $this->belongsTo(Country::class, 'whatsapp_country_id');
    }

    public function editor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public function hours(): HasMany
    {
        return $this->hasMany(BusinessHour::class)->orderBy('weekday');
    }

    public function specialDates(): HasMany
    {
        return $this->hasMany(BusinessSpecialDate::class)->orderBy('date');
    }

    // The public gets the special dates of the coming month; the panel gets all of them.
    public function loadSchedule(bool $upcomingOnly = false): static
    {
        $today = self::today();

        return $this->load([
            'hours',
            'specialDates' => fn ($query) => $query->when($upcomingOnly, fn ($query) => $query->whereBetween('date', [
                $today->toDateString(),
                $today->addDays(self::SPECIAL_DATES_AHEAD_DAYS)->toDateString(),
            ])),
        ]);
    }

    // When the week last changed; a screen sends it back so an older one can't overwrite a newer change.
    public function hoursVersion(): ?string
    {
        return $this->hours->max('updated_at')?->toISOString();
    }
}
