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
        $category = Category::query()->forceCreate(['name' => 'Niñas', 'slug' => 'ninas', 'active' => true]);
        $this->service('corte de puntas', ['category_id' => $category->id]);
        $this->service('Corte bob', ['category_id' => $category->id]);
        $this->service('Trenza francesa');
        $this->service('Corte oculto', ['category_id' => $category->id, 'active' => false]);

        $this->getJson('/api/services')->assertOk()
            ->assertJsonPath('data.*.name', ['Corte bob', 'corte de puntas', 'Trenza francesa'])
            ->assertJsonPath('data.0.category_id', $category->id)
            ->assertJsonPath('data.2.category_id', null);
    }

    public function test_the_catalog_does_not_expose_panel_fields(): void
    {
        Storage::fake('s3');
        $this->service('Corte bob', ['image_path' => 'services/bob.webp']);

        $service = $this->getJson('/api/services')->assertOk()->json('data.0');

        $this->assertSame(
            ['id', 'category_id', 'name', 'slug', 'description', 'price', 'duration_min', 'image_url'],
            array_keys($service),
        );
        $this->assertStringEndsWith('services/bob.webp', $service['image_url']);
    }

    public function test_an_empty_catalog_is_a_valid_answer(): void
    {
        $this->getJson('/api/services')->assertOk()->assertJsonPath('data', []);
    }

    private function service(string $name, array $data = []): void
    {
        static $number = 10000000;

        Service::query()->forceCreate([
            'name' => $name, 'slug' => str($name)->slug(), 'reference' => 'SRV-'.$number++, 'description' => 'Con calma.',
            'price' => 25000, 'duration_min' => 30, 'active' => true, ...$data,
        ]);
    }
}
