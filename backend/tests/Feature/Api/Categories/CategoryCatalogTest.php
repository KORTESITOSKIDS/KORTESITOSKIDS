<?php

namespace Tests\Feature\Api\Categories;

use App\Models\Category;
use App\Models\Service;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class CategoryCatalogTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_public_list_exposes_no_ids_or_panel_fields(): void
    {
        Storage::fake('s3');
        $category = Category::query()->forceCreate(['name' => 'Niñas', 'slug' => 'ninas', 'active' => true, 'image_path' => 'categories/ninas.webp']);
        Service::query()->forceCreate([
            'category_id' => $category->id, 'name' => 'Corte bob', 'slug' => 'corte-bob', 'reference' => 'SRV-10000000',
            'description' => 'Con calma.', 'price' => 25000, 'duration_min' => 30, 'active' => true,
        ]);

        $item = $this->getJson('/api/categories')->assertOk()->json('data.0');

        $this->assertSame(['name', 'slug', 'image_url'], array_keys($item));
        $this->assertStringEndsWith('categories/ninas.webp', $item['image_url']);
    }

    public function test_conditional_requests_reuse_an_unchanged_list_even_after_the_cache_expires(): void
    {
        $this->service('Corte bob', $this->category('Cortes', 'cortes'));
        $etag = $this->getJson('/api/categories')->assertOk()
            ->assertJsonPath('data.0.slug', 'cortes')->headers->get('ETag');

        $this->assertNotEmpty($etag);
        $this->getJson('/api/categories', ['If-None-Match' => $etag])
            ->assertNoContent(304)->assertHeader('ETag', $etag);

        $this->travel(61)->seconds();
        $this->getJson('/api/categories', ['If-None-Match' => $etag])->assertNoContent(304);
        $this->getJson('/api/categories', ['If-None-Match' => '"unrelated"'])
            ->assertOk()->assertHeader('ETag', $etag)->assertJsonPath('data.0.slug', 'cortes');
    }

    public function test_the_list_is_reused_for_sixty_seconds(): void
    {
        $this->getJson('/api/categories')->assertOk()->assertJsonPath('data', []);
        $this->service('Corte bob', $this->category('Cortes', 'cortes'));

        $this->travel(59)->seconds();
        $this->getJson('/api/categories')->assertOk()->assertJsonPath('data', []);

        $this->travel(1)->seconds();
        $this->getJson('/api/categories')->assertOk()->assertJsonPath('data.0.slug', 'cortes');
    }

    public function test_category_edits_order_and_deletion_refresh_the_list(): void
    {
        $this->service('Corte bob', $this->category('Cortes', 'cortes'));
        $this->service('Trenza', $this->category('Peinados', 'peinados'));
        $this->fromFrontend()->actingAs(User::factory()->admin()->create());
        $etag = $this->expectList(['cortes', 'peinados']);

        $this->putJson('/api/admin/categories/cortes', ['name' => 'Primer corte', 'active' => true])->assertOk();
        $etag = $this->expectList(['primer-corte', 'peinados'], $etag);

        $this->putJson('/api/admin/category-order', ['slugs' => ['peinados', 'primer-corte']])->assertOk();
        $etag = $this->expectList(['peinados', 'primer-corte'], $etag);

        $this->putJson('/api/admin/categories/peinados', ['name' => 'Peinados', 'active' => false])->assertOk();
        $etag = $this->expectList(['primer-corte'], $etag);

        $this->deleteJson('/api/admin/categories/primer-corte')->assertOk();
        $this->expectList([], $etag);
    }

    public function test_service_changes_refresh_the_list(): void
    {
        $bob = $this->service('Corte bob', $this->category('Cortes', 'cortes'));
        $braid = $this->service('Trenza', $this->category('Peinados', 'peinados'));
        $this->fromFrontend()->actingAs(User::factory()->admin()->create());
        $etag = $this->expectList(['cortes', 'peinados']);

        $this->putJson('/api/admin/services/'.$braid->reference, [
            'name' => 'Trenza', 'description' => 'Con calma.', 'price' => 25000, 'duration_min' => 30,
            'active' => false, 'category_slug' => 'peinados', 'expected_version' => $braid->fresh()->version,
        ])->assertOk();
        $etag = $this->expectList(['cortes'], $etag);

        $this->patchJson('/api/admin/services/category/'.$bob->reference, [
            'category_slug' => 'peinados', 'expected_category_slug' => 'cortes', 'expected_version' => $bob->fresh()->version,
        ])->assertOk();
        $this->expectList(['peinados'], $etag);
    }

    // Asking with the old version must bring the new list, and its own version must then answer 304.
    private function expectList(array $slugs, ?string $previous = null): string
    {
        $etag = $this->getJson('/api/categories', $previous ? ['If-None-Match' => $previous] : [])
            ->assertOk()->assertJsonPath('data.*.slug', $slugs)->headers->get('ETag');

        $this->assertNotEmpty($etag);
        $this->assertNotSame($previous, $etag);
        $this->getJson('/api/categories', ['If-None-Match' => $etag])->assertNoContent(304);

        return $etag;
    }

    private function category(string $name, string $slug): Category
    {
        return Category::query()->forceCreate(['name' => $name, 'slug' => $slug, 'active' => true]);
    }

    private function service(string $name, Category $category): Service
    {
        static $number = 10000000;

        return Service::query()->forceCreate([
            'category_id' => $category->id, 'name' => $name, 'slug' => str($name)->slug(), 'reference' => 'SRV-'.$number++,
            'description' => 'Con calma.', 'price' => 25000, 'duration_min' => 30, 'active' => true,
        ]);
    }
}
