<?php

namespace Tests\Feature\Api\Categories;

use App\Models\Category;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

class CategoryTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_create_and_update_categories_with_their_slug_and_editor(): void
    {
        $admin = User::factory()->admin()->create();
        $editor = User::factory()->admin()->create();
        $response = $this->fromFrontend()->actingAs($admin)->postJson('/api/admin/categories', [
            'name' => 'Cortes para niños', 'active' => true,
        ])->assertCreated()
            ->assertJsonPath('data.slug', 'cortes-para-ninos')
            ->assertJsonPath('data.updated_by', $admin->name)
            ->assertJsonPath('data.updated_by_email', $admin->email)
            ->assertJsonPath('data.image_url', null);

        $response->assertJsonMissingPath('data.id');
        $slug = $response->json('data.slug');
        $createdAt = $response->json('data.updated_at');
        $this->assertNotEmpty($createdAt);
        $this->assertDatabaseHas('categories', ['slug' => $slug, 'updated_by' => $admin->id]);

        $this->travel(1)->minutes();
        $updated = $this->actingAs($editor)->putJson("/api/admin/categories/{$slug}", [
            'name' => 'Primer corte', 'active' => false,
        ])->assertOk()
            ->assertJsonPath('data.slug', 'primer-corte')
            ->assertJsonPath('data.updated_by', $editor->name)
            ->assertJsonPath('data.updated_by_email', $editor->email)
            ->assertJsonPath('data.active', false);

        $this->assertNotSame($createdAt, $updated->json('data.updated_at'));
        $this->assertDatabaseHas('categories', ['slug' => 'primer-corte', 'updated_by' => $editor->id]);
        $this->putJson("/api/admin/categories/{$slug}", ['name' => 'Otro nombre', 'active' => true])
            ->assertNotFound()->assertJsonPath('message', 'Esta categoría cambió de nombre o ya no existe.');
        $this->deleteJson("/api/admin/categories/{$slug}")->assertNotFound();

        $this->getJson('/api/admin/categories')->assertOk()
            ->assertJsonPath('data.0.slug', 'primer-corte')
            ->assertJsonMissingPath('data.0.id')
            ->assertJsonPath('data.0.updated_by', $editor->name)
            ->assertJsonPath('data.0.updated_by_email', $editor->email);
    }

    public function test_names_are_unique_and_similar_names_get_different_slugs(): void
    {
        $this->fromFrontend()->actingAs(User::factory()->admin()->create());
        $first = $this->postJson('/api/admin/categories', ['name' => 'Cortés', 'active' => true])
            ->assertCreated()->assertJsonPath('data.slug', 'cortes');
        $this->postJson('/api/admin/categories', ['name' => ' Cortés ', 'active' => true])
            ->assertUnprocessable()->assertJsonValidationErrors('name', 'errors');
        $this->postJson('/api/admin/categories', ['name' => 'CORTÉS', 'active' => true])
            ->assertUnprocessable()->assertJsonPath('message', 'Ya existe una categoría con ese nombre.');

        $second = $this->postJson('/api/admin/categories', ['name' => 'Cortes', 'active' => true])->assertCreated();
        $this->assertStringStartsWith('cortes-', $second->json('data.slug'));

        $slug = $first->json('data.slug');
        $this->putJson("/api/admin/categories/{$slug}", ['name' => 'cortes', 'active' => true])
            ->assertUnprocessable()->assertJsonValidationErrors('name', 'errors');
        $this->putJson("/api/admin/categories/{$slug}", ['name' => 'CORTÉS', 'active' => true])
            ->assertOk()->assertJsonPath('data.slug', 'cortes');
    }

    public function test_the_database_rejects_names_that_only_differ_in_case(): void
    {
        $this->createCategory('Cortes infantiles', 'cortes-infantiles');

        $this->expectException(UniqueConstraintViolationException::class);
        $this->createCategory('cortes infantiles', 'otro-slug');
    }

    public function test_the_slug_changes_only_when_the_name_gives_a_different_one(): void
    {
        $this->fromFrontend()->actingAs(User::factory()->admin()->create());
        $this->createCategory('Primer corte', 'cortes-para-ninos');
        $this->createCategory('Barba', 'barba');
        $path = '/api/admin/categories/cortes-para-ninos';

        $this->putJson($path, ['name' => 'PRIMER  CORTE', 'active' => true])
            ->assertOk()->assertJsonPath('data.slug', 'cortes-para-ninos');
        $this->putJson($path, ['name' => 'Cortes para niños', 'active' => true])
            ->assertOk()->assertJsonPath('data.slug', 'cortes-para-ninos');

        $renamed = $this->putJson($path, ['name' => 'Barba y cejas', 'active' => true])->assertOk();
        $this->assertSame('barba-y-cejas', $renamed->json('data.slug'));
        $taken = $this->putJson('/api/admin/categories/barba-y-cejas', ['name' => 'Barba!', 'active' => true])->assertOk();
        $this->assertStringStartsWith('barba-', $taken->json('data.slug'));
        $this->assertNotSame('barba-y-cejas', $taken->json('data.slug'));
    }

    public function test_a_failed_upload_gets_a_spanish_message(): void
    {
        $disk = Storage::fake('s3');
        $this->fromFrontend()->actingAs(User::factory()->admin()->create())->withHeader('Accept', 'application/json');
        $file = UploadedFile::fake()->image('large.jpg');
        $image = new UploadedFile($file->getRealPath(), 'large.jpg', 'image/jpeg', UPLOAD_ERR_INI_SIZE, true);

        $this->post('/api/admin/categories', ['name' => 'Cortes', 'active' => '1', 'image' => $image])
            ->assertUnprocessable()
            ->assertJsonPath('message', 'No pudimos subir la imagen. Debe pesar máximo 10 MB.');
        $this->assertSame([], $disk->allFiles());
    }

    public function test_admin_routes_require_an_active_admin(): void
    {
        $this->fromFrontend()->getJson('/api/admin/categories')->assertUnauthorized();
        $this->actingAs(User::factory()->worker()->create())->getJson('/api/admin/categories')->assertForbidden();
        $this->actingAs(User::factory()->create())->postJson('/api/admin/categories', [
            'name' => 'Cortes', 'active' => true,
        ])->assertForbidden();
        $this->actingAs(User::factory()->admin()->create(['active' => false]))->getJson('/api/admin/categories')->assertForbidden();
    }

    public function test_public_list_follows_the_category_order_and_omits_hidden_categories_and_editor(): void
    {
        $this->createService($this->createCategory('Zonas', 'zonas'));
        $category = $this->createCategory('Cortes', 'cortes');
        $this->createService($category);
        $category->editor()->associate(User::factory()->admin()->create())->save();
        $this->createService($this->createCategory('Barba', 'barba', false));

        $this->getJson('/api/categories')->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.name', 'Zonas')
            ->assertJsonPath('data.1.name', 'Cortes')
            ->assertJsonMissingPath('data.0.updated_by')
            ->assertJsonMissingPath('data.0.updated_by_email')
            ->assertJsonMissingPath('data.0.updated_at');
    }

    public function test_public_list_filters_by_active_services_and_deletion_preserves_services(): void
    {
        $shown = $this->createCategory('Cortes', 'cortes');
        $serviceId = $this->createService($shown);
        $this->createService($this->createCategory('Barba', 'barba', false));
        $this->createService($this->createCategory('Zonas', 'zonas'), false);
        $this->createCategory('Spa', 'spa');

        $this->getJson('/api/categories')->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.slug', 'cortes');
        $this->fromFrontend()->actingAs(User::factory()->admin()->create())
            ->deleteJson("/api/admin/categories/{$shown->slug}")->assertOk();
        $this->assertDatabaseHas('services', ['id' => $serviceId, 'category_id' => null, 'active' => true]);
    }

    public function test_images_are_converted_replaced_removed_and_deleted(): void
    {
        $disk = Storage::fake('s3');
        $this->fromFrontend()->actingAs(User::factory()->admin()->create())->withHeader('Accept', 'application/json');

        $created = $this->post('/api/admin/categories', [
            'name' => 'Cortes', 'active' => '1', 'image' => UploadedFile::fake()->image('first.jpg', 1200, 900)->size(10240),
        ])->assertCreated();
        $slug = $created->json('data.slug');
        $category = fn () => Category::query()->where('slug', $slug)->firstOrFail();
        $firstPath = $category()->image_path;

        $disk->assertExists($firstPath);
        [$width, $height, $format] = getimagesizefromstring($disk->get($firstPath));
        $this->assertSame([800, 600, IMAGETYPE_WEBP], [$width, $height, $format]);
        $this->assertStringEndsWith('.webp', $created->json('data.image_url'));

        $path = "/api/admin/categories/{$slug}";
        $this->post($path, [
            '_method' => 'PUT', 'name' => 'Cortes', 'active' => '1', 'image' => UploadedFile::fake()->image('second.png'),
        ])->assertOk();
        $secondPath = $category()->image_path;

        $disk->assertMissing($firstPath);
        $disk->assertExists($secondPath);
        $this->putJson($path, ['name' => 'Cortes', 'active' => true, 'remove_image' => true])
            ->assertOk()->assertJsonPath('data.image_url', null);
        $disk->assertMissing($secondPath);

        $this->post($path, [
            '_method' => 'PUT', 'name' => 'Cortes', 'active' => '1', 'image' => UploadedFile::fake()->image('third.jpg'),
        ])->assertOk();
        $thirdPath = $category()->image_path;
        $this->deleteJson($path)->assertOk();
        $disk->assertMissing($thirdPath);
        $this->assertDatabaseMissing('categories', ['slug' => $slug]);
    }

    public function test_images_with_invalid_format_or_size_are_rejected(): void
    {
        $disk = Storage::fake('s3');
        $this->fromFrontend()->actingAs(User::factory()->admin()->create())->withHeader('Accept', 'application/json');

        $this->post('/api/admin/categories', [
            'name' => 'Cortes', 'active' => '1', 'image' => UploadedFile::fake()->create('test.pdf', 32, 'application/pdf'),
        ])->assertUnprocessable()->assertJsonValidationErrors('image', 'errors');

        $this->post('/api/admin/categories', [
            'name' => 'Cortes', 'active' => '1', 'image' => UploadedFile::fake()->image('large.png')->size(10241),
        ])->assertUnprocessable()->assertJsonValidationErrors('image', 'errors');
        $this->assertSame([], $disk->allFiles());
    }

    private function createCategory(string $name, string $slug, bool $active = true): Category
    {
        return Category::query()->forceCreate(compact('name', 'slug', 'active'));
    }

    private function createService(Category $category, bool $active = true): string
    {
        $id = (string) Str::uuid7();

        DB::table('services')->insert([
            'id' => $id,
            'category_id' => $category->id,
            'name' => $category->name,
            'slug' => $category->slug,
            'reference' => 'SRV-'.strtoupper(Str::random(12)),
            'description' => 'Servicio de prueba.',
            'price' => 35000,
            'duration_min' => 30,
            'active' => $active,
        ]);

        return $id;
    }
}
