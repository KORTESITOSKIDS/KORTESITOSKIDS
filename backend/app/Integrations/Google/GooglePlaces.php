<?php

namespace App\Integrations\Google;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class GooglePlaces
{
    private const URL = 'https://places.googleapis.com/v1/places/';

    // Google bills the highest tier of the fields asked: only these four.
    public const FIELDS = 'rating,userRatingCount,reviews,googleMapsUri';

    public function configured(): bool
    {
        return filled(config('services.google_places.key'));
    }

    // The rating and the (up to five) reviews of a place, or null when Google does not answer.
    public function reviews(string $placeId): ?array
    {
        $key = config('services.google_places.key');
        if (! $key) {
            return null;
        }

        try {
            $response = Http::withHeaders(['X-Goog-Api-Key' => $key, 'X-Goog-FieldMask' => self::FIELDS])
                ->acceptJson()
                ->timeout(5)
                ->get(self::URL.rawurlencode($placeId), ['languageCode' => 'es', 'regionCode' => 'CO']);
        } catch (ConnectionException) {
            Log::warning('Google Places did not answer.');

            return null;
        }

        // 429 means the daily quota set in Google Cloud ran out.
        if (! $response->successful()) {
            Log::warning('Google Places refused the request.', ['status' => $response->status()]);

            return null;
        }

        $place = $response->json();
        if (! is_array($place)) {
            return null;
        }

        return [
            'rating' => isset($place['rating']) ? round((float) $place['rating'], 1) : null,
            'total' => isset($place['userRatingCount']) ? (int) $place['userRatingCount'] : null,
            'google_url' => $this->https($place['googleMapsUri'] ?? null),
            'reviews' => collect(is_array($place['reviews'] ?? null) ? $place['reviews'] : [])
                ->filter(fn ($review) => is_array($review))->take(5)->map(fn (array $review) => $this->review($review))->values()->all(),
        ];
    }

    private function review(array $review): array
    {
        $author = is_array($review['authorAttribution'] ?? null) ? $review['authorAttribution'] : [];
        $text = is_array($review['text'] ?? null) ? $review['text'] : [];
        $original = is_array($review['originalText'] ?? null) ? $review['originalText'] : [];

        return [
            'author' => trim($this->string($author['displayName'] ?? null)) ?: 'Cliente de Google',
            'author_url' => $this->https($author['uri'] ?? null),
            'author_photo' => $this->https($author['photoUri'] ?? null),
            'rating' => (int) ($review['rating'] ?? 0),
            'text' => trim($this->string($text['text'] ?? $original['text'] ?? null)),
            // Google's policies ask to say when a review was translated.
            'translated' => isset($text['languageCode'], $original['languageCode']) && $text['languageCode'] !== $original['languageCode'],
            'published_relative' => $this->string($review['relativePublishTimeDescription'] ?? null) ?: null,
            'google_url' => $this->https($review['googleMapsUri'] ?? null),
        ];
    }

    private function string(mixed $value): string
    {
        return is_string($value) ? $value : '';
    }

    // Only secure links reach the page.
    private function https(mixed $url): ?string
    {
        return is_string($url) && str_starts_with($url, 'https://') && filter_var($url, FILTER_VALIDATE_URL) ? $url : null;
    }
}
