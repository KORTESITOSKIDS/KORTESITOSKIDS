<?php

namespace App\Actions\Reviews;

use App\Integrations\Google\GooglePlaces;
use App\Models\Business;
use App\Support\BusinessTime;
use Illuminate\Support\Facades\Cache;

class FetchGoogleReviews
{
    // Only 4 and 5 star reviews reach the page; the rating and the total stay as Google gives them.
    private const MIN_STARS = 4;

    public function __construct(private readonly GooglePlaces $places) {}

    // Google's policies forbid storing reviews: each call asks Google again, within a daily limit.
    public function handle(): array
    {
        $business = Business::query()->first();
        $placeId = $business?->is_visible ? $business->google_place_id : null;
        $links = $this->links($placeId);

        // Without a key nothing reaches Google, so nothing counts against the day's limit.
        $place = $placeId && $this->places->configured() && $this->withinDailyLimit() ? $this->places->reviews($placeId) : null;
        if (! $place || $place['rating'] === null) {
            return ['available' => false, 'rating' => null, 'total' => null, 'reviews' => [], ...$links];
        }

        return [
            'available' => true,
            'rating' => $place['rating'],
            'total' => $place['total'],
            'reviews' => array_values(array_filter($place['reviews'], fn (array $review) => $review['rating'] >= self::MIN_STARS)),
            'google_url' => $place['google_url'] ?? $links['google_url'],
            'write_review_url' => $links['write_review_url'],
        ];
    }

    // Only the number of calls of the day is kept, never what Google answers.
    private function withinDailyLimit(): bool
    {
        $key = 'google-places-calls:'.BusinessTime::today()->toDateString();
        Cache::add($key, 0, now()->addDays(2));

        return Cache::increment($key) <= config('services.google_places.daily_limit');
    }

    // Plain links to Google: they cost no calls, so they stay even without reviews.
    private function links(?string $placeId): array
    {
        if (! $placeId) {
            return ['google_url' => null, 'write_review_url' => null];
        }
        $id = rawurlencode($placeId);

        return [
            'google_url' => "https://www.google.com/maps/place/?q=place_id:{$id}",
            'write_review_url' => "https://search.google.com/local/writereview?placeid={$id}",
        ];
    }
}
