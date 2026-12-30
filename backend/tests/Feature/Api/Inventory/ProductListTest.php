<?php

namespace Tests\Feature\Api\Inventory;

use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

class ProductListTest extends TestCase
{
    use InventoryTestHelpers;
    use RefreshDatabase;

    private const LIST = '/api/admin/inventory/products';

    // A product above its minimum, unless the test says otherwise.
    private function product(string $name, array $overrides = []): string
    {
        return $this->createProduct(['name' => $name, 'min_stock' => 0, ...$overrides]);
    }

    public function test_the_server_sends_the_list_ten_at_a_time(): void
    {
        $this->actAsAdmin();
        foreach (range(1, 12) as $number) {
            $this->product(sprintf('Producto %02d', $number));
        }

        $this->getJson(self::LIST)->assertOk()
            ->assertJsonCount(10, 'data')
            ->assertJsonPath('meta', ['page' => 1, 'per_page' => 10, 'total' => 12])
            ->assertJsonPath('data.0.name', 'Producto 01');
        $this->getJson(self::LIST.'?page=2')->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('meta.page', 2)
            ->assertJsonPath('data.1.name', 'Producto 12');
    }

    public function test_the_search_looks_at_every_page_ignoring_case_and_accents(): void
    {
        $this->actAsAdmin();
        $this->postJson('/api/admin/inventory/categories', ['name' => 'Cuidado capilar'])->assertCreated();
        foreach (range(1, 10) as $number) {
            $this->product(sprintf('Gaseosa %02d', $number));
        }
        $tonic = $this->product('Tónico suave', ['category' => 'cuidado-capilar']);
        $loose = $this->product('Peinilla');
        Product::query()->where('sku', $loose)->update(['product_category_id' => null]);

        $this->getJson(self::LIST.'?page=2')->assertJsonPath('data.1.sku', $tonic);
        foreach (['tonico', 'TÓNICO', strtolower($tonic), 'capilar'] as $search) {
            $this->getJson(self::LIST.'?'.http_build_query(['search' => $search]))->assertOk()
                ->assertJsonCount(1, 'data')
                ->assertJsonPath('data.0.sku', $tonic);
        }
        $this->getJson(self::LIST.'?search=sin%20categoria')->assertJsonCount(1, 'data')->assertJsonPath('data.0.sku', $loose);
        $this->getJson(self::LIST.'?search=%25')->assertOk()->assertJsonCount(0, 'data');
    }

    public function test_the_filters_and_the_products_to_restock_go_first(): void
    {
        $this->actAsAdmin();
        $this->product('Agua', ['initial_stock' => 5]);
        $low = $this->product('Zumo', ['min_stock' => 4, 'initial_stock' => 1]);
        $supply = $this->product('Alcohol', ['type' => 'supply', 'sale_price' => null, 'initial_stock' => 2]);
        $this->product('Barra retirada', ['min_stock' => 4, 'active' => false]);

        $this->getJson(self::LIST)->assertJsonCount(4, 'data')->assertJsonPath('data.0.sku', $low);
        $this->getJson(self::LIST.'?filter=low')->assertJsonCount(1, 'data')->assertJsonPath('data.0.sku', $low);
        $this->getJson(self::LIST.'?filter=supply')->assertJsonCount(1, 'data')->assertJsonPath('data.0.sku', $supply);
        $this->getJson(self::LIST.'?filter=sale')->assertJsonCount(3, 'data');
        $this->getJson(self::LIST.'/counts')->assertOk()
            ->assertJsonPath('data', ['total' => 4, 'sale' => 3, 'supply' => 1, 'low' => 1]);
    }

    public function test_the_full_list_stops_at_its_cap(): void
    {
        $this->actAsAdmin();
        $category = ProductCategory::query()->value('id');
        $now = now();
        DB::table('products')->insert(array_map(fn (int $number) => [
            'id' => (string) Str::uuid7(),
            'sku' => sprintf('PRD-%08d', $number),
            'product_category_id' => $category,
            'name' => sprintf('Producto %03d', $number),
            'type' => 'supply',
            'purchase_price' => 100,
            'sale_price' => null,
            'stock' => 0,
            'min_stock' => 0,
            'active' => true,
            'version' => 1,
            'created_at' => $now,
            'updated_at' => $now,
        ], range(1, 301)));

        $this->getJson(self::LIST.'/all')->assertOk()->assertJsonCount(300, 'data');
        $this->getJson(self::LIST)->assertJsonPath('meta.total', 301);
    }

    public function test_wrong_list_parameters_are_explained_in_spanish(): void
    {
        $this->actAsAdmin();

        $this->getJson(self::LIST.'?page=0')->assertUnprocessable()->assertJsonPath('message', 'Elige una página válida.');
        $this->getJson(self::LIST.'?filter=todos')->assertUnprocessable()->assertJsonPath('message', 'Elige un filtro de productos válido.');
        foreach ([str_repeat('a', 121), ['a']] as $search) {
            $this->getJson(self::LIST.'?'.http_build_query(['search' => $search]))->assertUnprocessable()
                ->assertJsonPath('message', 'Escribe una búsqueda válida, de máximo 120 caracteres.');
        }
    }

    public function test_only_the_admin_gets_the_lists(): void
    {
        $this->fromFrontend()->actingAs(User::factory()->worker()->create());

        foreach ([self::LIST, self::LIST.'/counts', self::LIST.'/all'] as $url) {
            $this->getJson($url)->assertForbidden();
        }
    }
}
