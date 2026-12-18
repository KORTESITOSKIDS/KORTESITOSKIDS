<?php

namespace Tests\Feature\Api\Categories;

use App\Models\Category;
use App\Models\Service;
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
}
