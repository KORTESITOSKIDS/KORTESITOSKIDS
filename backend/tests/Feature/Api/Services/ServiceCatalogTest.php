<?php

namespace Tests\Feature\Api\Services;

use App\Models\Category;
use App\Models\Service;
use App\Models\User;
use App\Support\Cache\QueryCache;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Exceptions;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ServiceCatalogTest extends TestCase
{
    use RefreshDatabase;

    public function test_visitors_see_only_active_services_in_alphabetical_order(): void
    {
        $girls = $this->category('Niñas', 'ninas');
        $this->service('corte de puntas', $girls);
        $this->service('Corte bob', $girls);
        $this->service('Trenza francesa', $this->category('Trenzas', 'trenzas'));
        $this->service('Corte oculto', $girls, ['active' => false]);

        $this->getJson('/api/services')->assertOk()
            ->assertJsonPath('data.*.name', ['Corte bob', 'corte de puntas', 'Trenza francesa'])
            ->assertJsonPath('data.0.category_slug', 'ninas')
            ->assertJsonPath('data.2.category_slug', 'trenzas');
    }

    public function test_services_without_a_visible_category_are_listed_without_one(): void
    {
        $this->service('Corte bob', $this->category('Niñas', 'ninas'));
        $this->service('Mechas', $this->category('Tintes', 'tintes', false), ['featured' => true]);
        $this->service('Sin categoría', null, ['featured' => true]);

        $this->getJson('/api/services')->assertOk()
            ->assertJsonPath('data.*.name', ['Corte bob', 'Mechas', 'Sin categoría'])
            ->assertJsonPath('data.*.category_slug', ['ninas', null, null])
            ->assertJsonPath('data.1.featured', true);
    }

    public function test_the_catalog_exposes_no_ids_or_panel_fields(): void
    {
        Storage::fake('s3');
        $this->service('Corte bob', $this->category('Niñas', 'ninas'), ['image_path' => 'services/bob.webp']);

        $service = $this->getJson('/api/services')->assertOk()->json('data.0');

        $this->assertSame(
            ['name', 'slug', 'category_slug', 'description', 'price', 'duration_min', 'featured', 'image_url', 'video_url'],
            array_keys($service),
        );
        $this->assertStringEndsWith('services/bob.webp', $service['image_url']);
    }

    public function test_an_empty_catalog_is_a_valid_answer(): void
    {
        $this->getJson('/api/services')->assertOk()->assertJsonPath('data', []);
    }

    public function test_conditional_requests_reuse_an_unchanged_catalog_even_after_the_cache_expires(): void
    {
        $this->service('Corte bob', $this->category('Cortes', 'cortes'));
        $etag = $this->getJson('/api/services')->assertOk()
            ->assertJsonPath('data.0.name', 'Corte bob')->headers->get('ETag');

        $this->assertNotEmpty($etag);
        $this->getJson('/api/services', ['If-None-Match' => $etag])
            ->assertNoContent(304)->assertHeader('ETag', $etag);

        $this->travel(61)->seconds();
        $this->getJson('/api/services', ['If-None-Match' => $etag])
            ->assertNoContent(304)->assertHeader('ETag', $etag);
        $this->getJson('/api/services', ['If-None-Match' => '"unrelated"'])
            ->assertOk()->assertHeader('ETag', $etag)->assertJsonPath('data.0.name', 'Corte bob');
    }

    public function test_changed_category_returns_a_new_etag_and_the_updated_catalog(): void
    {
        $category = $this->category('Cortes', 'cortes');
        $this->service('Corte bob', $category);
        $etag = $this->getJson('/api/services')->assertOk()->headers->get('ETag');
        $this->fromFrontend()->actingAs(User::factory()->admin()->create());
        $this->putJson('/api/admin/categories/'.$category->slug, ['name' => 'Cortes', 'active' => false])->assertOk();

        $updated = $this->getJson('/api/services', ['If-None-Match' => $etag])
            ->assertOk()->assertJsonPath('data.0.category_slug', null);
        $newEtag = $updated->headers->get('ETag');
        $this->assertNotEmpty($newEtag);
        $this->assertNotSame($etag, $newEtag);
        $this->getJson('/api/services', ['If-None-Match' => $newEtag])->assertNoContent(304);
    }

    public function test_cross_origin_frontend_can_send_and_read_the_catalog_etag(): void
    {
        config(['cors.allowed_origins' => ['http://localhost:5173']]);
        $origin = ['Origin' => 'http://localhost:5173'];
        $etag = $this->getJson('/api/services', $origin)->assertOk()
            ->assertHeader('Access-Control-Expose-Headers', 'ETag')->headers->get('ETag');

        $this->getJson('/api/services', $origin + ['If-None-Match' => $etag])
            ->assertNoContent(304)->assertHeader('Access-Control-Expose-Headers', 'ETag')
            ->assertHeader('Access-Control-Allow-Origin', 'http://localhost:5173');

        $this->options('/api/services', [], $origin + [
            'Access-Control-Request-Method' => 'GET',
            'Access-Control-Request-Headers' => 'if-none-match',
        ])->assertNoContent()->assertHeader('Access-Control-Allow-Headers', 'if-none-match')
            ->assertHeader('Access-Control-Max-Age', '600');
    }

    public function test_catalog_reuses_results_for_sixty_seconds(): void
    {
        $this->getJson('/api/services')->assertOk()->assertJsonPath('data', []);
        $this->service('Corte bob', $this->category('Niñas', 'ninas'));

        $this->travel(59)->seconds();
        $this->getJson('/api/services')->assertOk()->assertJsonPath('data', []);

        $this->travel(1)->seconds();
        $this->getJson('/api/services')->assertOk()->assertJsonPath('data.0.name', 'Corte bob');
    }

    public function test_category_edits_and_deletion_invalidate_the_service_catalog(): void
    {
        $category = $this->category('Cortes', 'cortes');
        $this->service('Corte bob', $category);
        $this->getJson('/api/services')->assertOk()->assertJsonPath('data.0.category_slug', 'cortes');

        $this->fromFrontend()->actingAs(User::factory()->admin()->create());
        $this->putJson('/api/admin/categories/'.$category->slug, ['name' => 'Primer corte', 'active' => true])->assertOk();
        $this->getJson('/api/services')->assertOk()->assertJsonPath('data.0.category_slug', 'primer-corte');

        $this->deleteJson('/api/admin/categories/primer-corte')->assertOk();
        $this->getJson('/api/services')->assertOk()
            ->assertJsonPath('data.0.name', 'Corte bob')->assertJsonPath('data.0.category_slug', null);
    }

    public function test_invalidating_a_query_prevents_an_in_flight_result_from_restoring_the_old_value(): void
    {
        $cache = app(QueryCache::class);

        $old = $cache->remember('example', 'list', function () use ($cache) {
            $cache->invalidate('example');
            $cache->remember('example', 'list', fn () => ['new']);

            return ['old'];
        });

        $this->assertSame(['old'], $old);
        $this->assertSame(['new'], $cache->remember('example', 'list', fn () => ['unexpected']));
    }

    public function test_hidden_category_stays_hidden_after_the_query_cache_recovers(): void
    {
        Exceptions::fake();
        $category = $this->category('Cortes', 'cortes');
        $this->service('Corte bob', $category);
        $this->getJson('/api/services')->assertOk()->assertJsonPath('data.0.category_slug', 'cortes');

        config(['cache.query_store' => 'unavailable']);
        $this->fromFrontend()->actingAs(User::factory()->admin()->create());
        $this->putJson('/api/admin/categories/'.$category->slug, ['name' => 'Cortes', 'active' => false])->assertOk();
        $this->getJson('/api/services')->assertOk()->assertJsonPath('data.0.category_slug', null);

        config(['cache.query_store' => 'array']);
        $this->getJson('/api/services')->assertOk()->assertJsonPath('data.0.category_slug', null);
    }

    private function category(string $name, string $slug, bool $active = true): Category
    {
        return Category::query()->forceCreate(compact('name', 'slug', 'active'));
    }

    private function service(string $name, ?Category $category, array $data = []): void
    {
        static $number = 10000000;

        Service::query()->forceCreate([
            'category_id' => $category?->id, 'name' => $name, 'slug' => str($name)->slug(), 'reference' => 'SRV-'.$number++,
            'description' => 'Con calma.', 'price' => 25000, 'duration_min' => 30, 'active' => true, ...$data,
        ]);
    }
}
