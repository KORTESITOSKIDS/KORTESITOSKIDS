<?php

namespace Tests\Feature\Api\Inventory;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProductTest extends TestCase
{
    use InventoryTestHelpers;
    use RefreshDatabase;

    private const ENDPOINT = '/api/admin/inventory/products';

    public function test_admin_creates_a_sale_product_with_all_its_fields_and_initial_stock(): void
    {
        $this->actAsAdmin();

        $created = $this->postJson(self::ENDPOINT, $this->productPayload(['initial_stock' => 12]))
            ->assertCreated()
            ->assertJsonPath('data.name', 'Gaseosa')
            ->assertJsonPath('data.type', 'sale')
            ->assertJsonPath('data.category', ['slug' => 'bebidas', 'name' => 'Bebidas'])
            ->assertJsonPath('data.purchase_price', 2500)
            ->assertJsonPath('data.sale_price', 4000)
            ->assertJsonPath('data.stock', 12)
            ->assertJsonPath('data.min_stock', 3)
            ->assertJsonPath('data.low', false)
            ->assertJsonMissingPath('data.id')
            ->assertJsonMissingPath('data.product_category_id');

        $sku = $created->json('data.sku');
        $this->assertMatchesRegularExpression('/^PRD-\d{8}$/', $sku);
        $this->getJson(self::ENDPOINT.'/'.$sku)->assertOk()->assertJsonPath('data.stock', 12);
        $this->getJson(self::ENDPOINT.'/'.$sku.'/movements')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.type', 'entry')
            ->assertJsonPath('data.0.quantity', 12)
            ->assertJsonPath('data.0.reason', 'Cantidad inicial');
    }

    public function test_a_supply_has_no_sale_price_and_a_sale_product_needs_one(): void
    {
        $this->actAsAdmin();

        $this->postJson(self::ENDPOINT, $this->productPayload(['name' => 'Champú', 'type' => 'supply', 'sale_price' => 9000]))
            ->assertCreated()
            ->assertJsonPath('data.sale_price', null)
            ->assertJsonPath('data.stock', 0);

        $this->postJson(self::ENDPOINT, $this->productPayload(['name' => 'Papitas', 'sale_price' => null]))
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['sale_price' => 'Escribe el precio de venta.']);
    }

    public function test_editing_keeps_the_sku_and_never_changes_the_stock_directly(): void
    {
        $this->actAsAdmin();
        $sku = $this->createProduct(['initial_stock' => 5]);

        $this->editProduct($sku, ['name' => 'Gaseosa 400 ml', 'sale_price' => 4500])
            ->assertOk()
            ->assertJsonPath('data.sku', $sku)
            ->assertJsonPath('data.sale_price', 4500)
            ->assertJsonPath('data.stock', 5);

        $this->editProduct($sku, ['initial_stock' => 40])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('initial_stock');
    }

    public function test_a_form_opened_before_another_change_cannot_overwrite_it(): void
    {
        $this->actAsAdmin();
        $this->postJson('/api/admin/inventory/categories', ['name' => 'Snacks'])->assertCreated();
        $sku = $this->createProduct(['initial_stock' => 5]);
        $url = self::ENDPOINT.'/'.$sku;
        $opened = $this->getJson($url)->assertJsonPath('data.version', 1)->json('data.version');

        $this->putJson($url, $this->productPayload(['sale_price' => 4500]))
            ->assertJsonValidationErrors(['expected_version' => 'Recarga la página para consultar la versión del producto.']);

        // A sale does not count: the form never changes the stock.
        $this->move($sku, ['type' => 'sale', 'quantity' => 1])->assertCreated();
        $this->putJson($url, $this->productPayload(['sale_price' => 4500, 'expected_version' => $opened]))
            ->assertOk()
            ->assertJsonPath('data.version', 2);

        $this->putJson($url, $this->productPayload(['min_stock' => 1, 'expected_version' => $opened]))
            ->assertConflict()
            ->assertJsonPath('message', 'Alguien más cambió este producto. Revisa los datos actuales y vuelve a guardar.');
        $this->assertDatabaseHas('products', ['sku' => $sku, 'sale_price' => 4500, 'min_stock' => 3, 'stock' => 4, 'version' => 2]);

        $this->patchJson($url.'/category', ['category' => 'snacks', 'expected_category' => 'bebidas', 'expected_version' => 2])
            ->assertOk()
            ->assertJsonPath('data.version', 3);
        $this->putJson($url, $this->productPayload(['sale_price' => 4500, 'min_stock' => 1, 'expected_version' => 2]))->assertConflict();
        $this->getJson($url)->assertJsonPath('data.category.slug', 'snacks')->assertJsonPath('data.min_stock', 3);

        $this->putJson($url, $this->productPayload(['category' => 'snacks', 'sale_price' => 4500, 'expected_version' => 3]))
            ->assertOk()
            ->assertJsonPath('data.version', 3);
    }

    public function test_a_purchase_with_a_new_cost_stops_an_older_form_from_erasing_it(): void
    {
        $this->actAsAdmin();
        $sku = $this->createProduct(['purchase_price' => 1800, 'initial_stock' => 5]);
        $url = self::ENDPOINT.'/'.$sku;
        $opened = $this->getJson($url)->json('data.version');

        $this->move($sku, ['type' => 'entry', 'quantity' => 5, 'unit_cost' => 1800])->assertCreated()->assertJsonPath('data.product.version', $opened);
        $this->move($sku, ['type' => 'entry', 'quantity' => 5, 'unit_cost' => 2000])->assertCreated()->assertJsonPath('data.product.version', $opened + 1);

        $this->putJson($url, $this->productPayload(['purchase_price' => 1800, 'min_stock' => 9, 'expected_version' => $opened]))
            ->assertConflict()
            ->assertJsonPath('message', 'Alguien más cambió este producto. Revisa los datos actuales y vuelve a guardar.');
        $this->assertDatabaseHas('products', ['sku' => $sku, 'purchase_price' => 2000, 'min_stock' => 3]);

        $this->editProduct($sku, ['purchase_price' => 2000, 'min_stock' => 9])->assertOk()->assertJsonPath('data.min_stock', 9);
    }

    public function test_names_are_unique_ignoring_case_and_unknown_categories_are_rejected(): void
    {
        $this->actAsAdmin();
        $this->createProduct();

        $this->postJson(self::ENDPOINT, $this->productPayload(['name' => 'GASEOSA']))
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['name' => 'Ya existe un producto con ese nombre.']);

        $this->postJson(self::ENDPOINT, $this->productPayload(['name' => 'Papitas', 'category' => 'snacks']))
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['category' => 'La categoría seleccionada ya no existe.']);

        $this->getJson(self::ENDPOINT.'/PRD-00000000')->assertNotFound();
    }

    public function test_products_below_the_minimum_appear_in_the_low_stock_list(): void
    {
        $this->actAsAdmin();
        $low = $this->createProduct(['name' => 'Gaseosa', 'initial_stock' => 2, 'min_stock' => 3]);
        $this->createProduct(['name' => 'Papitas', 'initial_stock' => 3, 'min_stock' => 3]);
        $this->createProduct(['name' => 'Jugo', 'initial_stock' => 0, 'min_stock' => 5, 'active' => false]);

        $this->getJson(self::ENDPOINT.'/low-stock')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.sku', $low)
            ->assertJsonPath('data.0.low', true);
    }

    public function test_values_out_of_range_are_explained_in_spanish(): void
    {
        $this->actAsAdmin();

        $this->postJson(self::ENDPOINT, $this->productPayload(['purchase_price' => 3000000000]))
            ->assertUnprocessable()
            ->assertJsonPath('message', 'Escribe un precio de compra entre $ 0 y $ 2.147.483.647.');
        $this->postJson(self::ENDPOINT, $this->productPayload(['sale_price' => 3000000000]))
            ->assertJsonPath('message', 'Escribe un precio de venta entre $ 1 y $ 2.147.483.647.');
        $this->postJson(self::ENDPOINT, $this->productPayload(['min_stock' => 2000000]))
            ->assertJsonPath('message', 'Escribe una cantidad mínima entre 0 y 1.000.000 unidades.');
        $this->postJson(self::ENDPOINT, $this->productPayload(['initial_stock' => 2000000]))
            ->assertJsonPath('message', 'Escribe una cantidad disponible entre 0 y 1.000.000 unidades.');
        $this->postJson(self::ENDPOINT, $this->productPayload(['active' => 'tal vez']))
            ->assertJsonValidationErrors(['active' => 'Elige si el producto está activo o retirado.']);
        $this->postJson(self::ENDPOINT, $this->productPayload(['name' => ['Gaseosa'], 'category' => ['bebidas']]))
            ->assertJsonValidationErrors(['name' => 'Escribe el nombre del producto.', 'category' => 'Elige una categoría válida.']);
    }
}
