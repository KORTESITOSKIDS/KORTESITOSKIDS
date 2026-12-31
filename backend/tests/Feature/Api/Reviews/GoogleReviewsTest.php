<?php

namespace Tests\Feature\Api\Reviews;

use App\Integrations\Google\GooglePlaces;
use App\Models\Business;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class GoogleReviewsTest extends TestCase
{
    use RefreshDatabase;

    private const PLACE = 'ChIJ-kortesitos';

    private const KEY = 'test-places-key';

    protected function setUp(): void
    {
        parent::setUp();
        config(['services.google_places.key' => self::KEY, 'services.google_places.daily_limit' => 30]);
        Business::current()->update(['google_place_id' => self::PLACE, 'is_visible' => true]);
        Cache::flush();
    }

    private function googleAnswers(int $reviews = 2, array $stars = []): void
    {
        Http::fake(['places.googleapis.com/*' => Http::response([
            'rating' => 4.86,
            'userRatingCount' => 512,
            'googleMapsUri' => 'https://maps.google.com/?cid=123',
            'reviews' => array_map(fn (int $i) => [
                'rating' => $stars[$i - 1] ?? 5,
                'text' => ['text' => " Excelente atención {$i} ", 'languageCode' => 'es'],
                'publishTime' => '2026-12-10T15:00:00Z',
                'relativePublishTimeDescription' => 'hace 2 semanas',
                'googleMapsUri' => "https://www.google.com/maps/reviews/{$i}",
                'authorAttribution' => ['displayName' => "Ana {$i}", 'uri' => "https://www.google.com/maps/contrib/{$i}", 'photoUri' => 'javascript:alert(1)'],
            ], range(1, $reviews)),
        ])]);
    }

    public function test_the_reviews_come_from_google_without_the_key(): void
    {
        $this->googleAnswers();

        $response = $this->getJson('/api/reviews')
            ->assertOk()
            ->assertHeader('Cache-Control', 'no-store, private')
            ->assertJsonPath('success', true)
            ->assertJsonPath('code', 200)
            ->assertJsonPath('data.available', true)
            ->assertJsonPath('data.rating', 4.9)
            ->assertJsonPath('data.total', 512)
            ->assertJsonPath('data.google_url', 'https://maps.google.com/?cid=123')
            ->assertJsonPath('data.write_review_url', 'https://search.google.com/local/writereview?placeid='.self::PLACE)
            ->assertJsonPath('data.reviews.0.author', 'Ana 1')
            ->assertJsonPath('data.reviews.0.text', 'Excelente atención 1')
            ->assertJsonPath('data.reviews.0.rating', 5)
            ->assertJsonPath('data.reviews.0.translated', false)
            ->assertJsonPath('data.reviews.0.published_relative', 'hace 2 semanas')
            ->assertJsonPath('data.reviews.0.author_url', 'https://www.google.com/maps/contrib/1')
            // A link that is not https never reaches the page.
            ->assertJsonPath('data.reviews.0.author_photo', null);

        $this->assertStringNotContainsString(self::KEY, $response->getContent());
        Http::assertSent(fn (Request $request) => str_starts_with($request->url(), 'https://places.googleapis.com/v1/places/'.self::PLACE)
            && $request->hasHeader('X-Goog-Api-Key', self::KEY)
            && $request->hasHeader('X-Goog-FieldMask', GooglePlaces::FIELDS)
            && $request['languageCode'] === 'es');
    }

    public function test_only_four_and_five_star_reviews_reach_the_page(): void
    {
        $this->googleAnswers(5, [5, 3, 4, 2, 1]);

        $this->getJson('/api/reviews')
            ->assertOk()
            ->assertJsonPath('data.available', true)
            ->assertJsonPath('data.rating', 4.9)
            ->assertJsonPath('data.total', 512)
            ->assertJsonCount(2, 'data.reviews')
            ->assertJsonPath('data.reviews.0.author', 'Ana 1')
            ->assertJsonPath('data.reviews.1.author', 'Ana 3');
    }

    public function test_the_rating_stays_when_no_review_reaches_four_stars(): void
    {
        $this->googleAnswers(2, [3, 1]);

        $this->getJson('/api/reviews')
            ->assertOk()
            ->assertJsonPath('data.available', true)
            ->assertJsonPath('data.rating', 4.9)
            ->assertJsonPath('data.reviews', []);
    }

    public function test_only_five_reviews_are_shown_and_nothing_is_stored(): void
    {
        $this->googleAnswers(7);
        DB::enableQueryLog();

        $this->getJson('/api/reviews')->assertOk()->assertJsonCount(5, 'data.reviews');

        $writes = collect(DB::getQueryLog())->pluck('query')->filter(fn (string $sql) => preg_match('/^\s*(insert|update|delete)/i', $sql) && ! str_contains($sql, '"cache'));
        $this->assertCount(0, $writes);
    }

    public function test_a_google_failure_or_an_empty_quota_leaves_only_the_links(): void
    {
        Http::fake(['places.googleapis.com/*' => Http::response(['error' => ['status' => 'RESOURCE_EXHAUSTED']], 429)]);

        $this->getJson('/api/reviews')
            ->assertOk()
            ->assertJsonPath('data.available', false)
            ->assertJsonPath('data.rating', null)
            ->assertJsonPath('data.reviews', [])
            ->assertJsonPath('data.google_url', 'https://www.google.com/maps/place/?q=place_id:'.self::PLACE)
            ->assertJsonPath('data.write_review_url', 'https://search.google.com/local/writereview?placeid='.self::PLACE);
    }

    public function test_google_is_not_asked_without_a_place_a_key_or_a_visible_business(): void
    {
        Http::fake();

        config(['services.google_places.key' => null]);
        $this->getJson('/api/reviews')->assertOk()->assertJsonPath('data.available', false);

        config(['services.google_places.key' => self::KEY]);
        Business::current()->update(['is_visible' => false]);
        $this->getJson('/api/reviews')->assertOk()->assertJsonPath('data.available', false)->assertJsonPath('data.google_url', null);

        Business::current()->update(['is_visible' => true, 'google_place_id' => null]);
        $this->getJson('/api/reviews')->assertOk()->assertJsonPath('data.available', false)->assertJsonPath('data.write_review_url', null);

        Http::assertNothingSent();
    }

    public function test_the_server_daily_limit_stops_the_calls_and_resets_the_next_day(): void
    {
        config(['services.google_places.daily_limit' => 2]);
        // 11:30 pm in Bogotá is already the next day in UTC.
        Carbon::setTestNow('2026-12-31 04:30:00');
        $this->googleAnswers();

        $this->getJson('/api/reviews')->assertJsonPath('data.available', true);
        $this->getJson('/api/reviews')->assertJsonPath('data.available', true);
        $this->getJson('/api/reviews')->assertJsonPath('data.available', false);
        Http::assertSentCount(2);

        Carbon::setTestNow('2026-12-31 05:30:00');
        $this->getJson('/api/reviews')->assertJsonPath('data.available', true);
        Http::assertSentCount(3);
    }

    public function test_a_visitor_gets_five_calls_an_hour(): void
    {
        $this->googleAnswers();
        config(['services.google_places.daily_limit' => 100]);

        foreach (range(1, 5) as $call) {
            $this->getJson('/api/reviews')->assertOk();
        }

        $this->getJson('/api/reviews')
            ->assertStatus(429)
            ->assertJsonPath('success', false)
            ->assertJsonPath('code', 429);
    }

    public function test_calls_without_a_key_do_not_spend_the_daily_limit(): void
    {
        config(['services.google_places.key' => null, 'services.google_places.daily_limit' => 1]);
        $this->googleAnswers();

        $this->getJson('/api/reviews')->assertJsonPath('data.available', false);
        $this->getJson('/api/reviews')->assertJsonPath('data.available', false);

        config(['services.google_places.key' => self::KEY]);
        $this->getJson('/api/reviews')->assertJsonPath('data.available', true);
        Http::assertSentCount(1);
    }

    public function test_a_timeout_or_an_odd_answer_leaves_only_the_links(): void
    {
        Http::fake(fn () => throw new ConnectionException('timeout'));
        $this->getJson('/api/reviews')->assertOk()->assertJsonPath('data.available', false)->assertJsonPath('data.reviews', []);

        Http::fake(['places.googleapis.com/*' => Http::response('no es json', 200)]);
        $this->getJson('/api/reviews')->assertOk()->assertJsonPath('data.available', false);
    }

    public function test_odd_review_fields_never_break_the_page(): void
    {
        Http::fake(['places.googleapis.com/*' => Http::response([
            'rating' => 4.5,
            'userRatingCount' => 10,
            'reviews' => [
                'no es una reseña',
                [
                    'rating' => 5,
                    'text' => ['text' => 'Great haircut', 'languageCode' => 'es'],
                    'originalText' => ['text' => 'Great haircut', 'languageCode' => 'en'],
                    'authorAttribution' => ['displayName' => ['raro'], 'uri' => 'http://www.google.com/maps/contrib/1'],
                ],
            ],
        ])]);

        $this->getJson('/api/reviews')
            ->assertOk()
            ->assertJsonCount(1, 'data.reviews')
            ->assertJsonPath('data.reviews.0.author', 'Cliente de Google')
            ->assertJsonPath('data.reviews.0.author_url', null)
            ->assertJsonPath('data.reviews.0.translated', true);
    }
}
