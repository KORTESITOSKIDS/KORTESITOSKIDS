<?php

namespace Tests\Feature\Api\Services;

use App\Models\Category;
use App\Models\Service;
use Illuminate\Foundation\Testing\RefreshDatabase;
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

    public function test_services_of_hidden_or_deleted_categories_stay_private(): void
    {
        $this->service('Corte bob', $this->category('Niñas', 'ninas'));
        $this->service('Mechas', $this->category('Tintes', 'tintes', false), ['featured' => true]);
        $this->service('Sin categoría', null, ['featured' => true]);

        $this->getJson('/api/services')->assertOk()->assertJsonPath('data.*.name', ['Corte bob']);
    }

    public function test_the_catalog_exposes_no_ids_or_panel_fields(): void
    {
        Storage::fake('s3');
        $this->service('Corte bob', $this->category('Niñas', 'ninas'), ['image_path' => 'services/bob.webp']);

        $service = $this->getJson('/api/services')->assertOk()->json('data.0');

        $this->assertSame(
            ['name', 'slug', 'category_slug', 'description', 'price', 'duration_min', 'featured', 'image_url'],
            array_keys($service),
        );
        $this->assertStringEndsWith('services/bob.webp', $service['image_url']);
    }

    public function test_an_empty_catalog_is_a_valid_answer(): void
    {
        $this->getJson('/api/services')->assertOk()->assertJsonPath('data', []);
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
