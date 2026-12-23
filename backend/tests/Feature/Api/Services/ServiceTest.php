<?php

namespace Tests\Feature\Api\Services;

use App\Models\Category;
use App\Models\Service;
use App\Models\User;
use App\Models\Worker;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

class ServiceTest extends TestCase
{
    use RefreshDatabase;

    private const ENDPOINT = '/api/admin/services';

    public function test_admin_can_create_read_rename_and_hide_a_service(): void
    {
        $admin = User::factory()->admin()->create();
        $category = Category::query()->forceCreate(['name' => 'Cortes', 'slug' => 'cortes', 'active' => true]);
        $payload = $this->payload(['category_slug' => $category->slug]);

        $created = $this->fromFrontend()->actingAs($admin)->postJson(self::ENDPOINT, $payload)
            ->assertCreated()
            ->assertJsonPath('data.slug', 'corte-infantil')
            ->assertJsonPath('data.category_slug', 'cortes')
            ->assertJsonMissingPath('data.id')
            ->assertJsonMissingPath('data.category_id')
            ->assertJsonPath('data.price', 35000)
            ->assertJsonPath('data.duration_min', 30)
            ->assertJsonPath('data.featured', false)
            ->assertJsonPath('data.updated_by', $admin->id)
            ->assertJsonPath('data.worker_ids', []);

        $reference = $created->json('data.reference');
        $this->assertMatchesRegularExpression('/^SRV-\d{8}$/', $reference);
        $this->getJson(self::ENDPOINT.'/'.$reference)->assertOk()->assertJsonPath('data.description', $payload['description']);

        $renamed = $this->putJson(self::ENDPOINT.'/'.$reference, $this->edit($reference, [
            'name' => 'Primer corte', 'active' => false, 'description' => null, 'category_slug' => null,
        ]))->assertOk()
            ->assertJsonPath('data.reference', $reference)
            ->assertJsonPath('data.slug', 'primer-corte')
            ->assertJsonPath('data.active', false)
            ->assertJsonPath('data.category_slug', null);

        $renamed->assertJsonMissingPath('data.id');
        $this->assertDatabaseHas('services', ['reference' => $reference, 'active' => false, 'slug' => 'primer-corte']);
        $this->getJson(self::ENDPOINT.'/'.$reference)->assertOk()->assertJsonPath('data.slug', 'primer-corte');
        $this->deleteJson(self::ENDPOINT.'/'.$reference)->assertNotFound();
        $this->getJson(self::ENDPOINT.'/'.Service::query()->value('id'))->assertNotFound();
        $this->getJson(self::ENDPOINT.'/SRV-00000000')->assertNotFound();
    }

    public function test_admin_can_feature_a_service_and_hide_it_without_losing_the_selection(): void
    {
        $this->fromFrontend()->actingAs(User::factory()->admin()->create());
        $category = Category::query()->forceCreate(['name' => 'Cortes', 'slug' => 'cortes', 'active' => true]);
        $payload = $this->payload(['category_slug' => $category->slug, 'featured' => true]);
        $this->getJson('/api/services')->assertOk()->assertJsonPath('data', []);
        $created = $this->postJson(self::ENDPOINT, $payload)->assertCreated()
            ->assertJsonPath('data.featured', true);
        $reference = $created->json('data.reference');
        $url = self::ENDPOINT.'/'.$reference;

        $etag = $this->getJson('/api/services')->assertOk()->assertJsonPath('data.0.featured', true)->headers->get('ETag');
        $this->putJson($url, $this->edit($reference, ['price' => 40000, 'category_slug' => $category->slug]))->assertOk()
            ->assertJsonPath('data.featured', true);
        $updated = $this->getJson('/api/services', ['If-None-Match' => $etag])->assertOk()->assertJsonPath('data.0.price', 40000);
        $this->assertNotSame($etag, $updated->headers->get('ETag'));
        $this->putJson($url, $this->edit($reference, ['active' => false]))->assertOk()
            ->assertJsonPath('data.featured', true);
        $this->getJson('/api/services')->assertOk()->assertJsonPath('data', []);
        $this->putJson($url, $this->edit($reference))->assertOk()->assertJsonPath('data.featured', true);
        $this->getJson('/api/services')->assertOk()->assertJsonPath('data.0.featured', true);
        $this->putJson($url, $this->edit($reference, ['featured' => 'invalid']))->assertUnprocessable()
            ->assertJsonValidationErrors('featured');
        $this->putJson($url, $this->edit($reference, ['featured' => false]))->assertOk()
            ->assertJsonPath('data.featured', false);
        $this->getJson('/api/services')->assertOk()->assertJsonPath('data.0.featured', false);
    }

    public function test_duplicate_slugs_receive_a_suffix_and_an_equivalent_rename_changes_the_slug(): void
    {
        $this->fromFrontend()->actingAs(User::factory()->admin()->create());
        $first = $this->postJson(self::ENDPOINT, $this->payload())->assertCreated();
        $second = $this->postJson(self::ENDPOINT, $this->payload(['name' => 'Córte Infantil']))->assertCreated();

        $this->assertStringStartsWith('corte-infantil-', $second->json('data.slug'));
        $this->assertNotSame($first->json('data.reference'), $second->json('data.reference'));

        $this->putJson(self::ENDPOINT.'/'.$first->json('data.reference'), $this->edit($first->json('data.reference'), ['name' => 'Corte Infantil']))
            ->assertOk()->assertJsonPath('data.reference', $first->json('data.reference'))
            ->assertJsonMissing(['slug' => 'corte-infantil']);
    }

    public function test_list_returns_ten_services_per_page_with_metadata(): void
    {
        foreach (range(12, 1) as $number) {
            Service::query()->forceCreate($this->payload([
                'name' => sprintf('Servicio %02d', $number),
                'slug' => 'servicio-'.$number,
                'reference' => 'SRV-'.$number,
            ]));
        }

        $this->fromFrontend()->actingAs(User::factory()->admin()->create())
            ->getJson(self::ENDPOINT)->assertOk()->assertJsonCount(10, 'data')
            ->assertJsonPath('data.0.name', 'Servicio 01')
            ->assertJsonPath('meta', ['page' => 1, 'per_page' => 10, 'total' => 12]);

        $this->getJson(self::ENDPOINT.'?page=2')->assertOk()->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.name', 'Servicio 11')
            ->assertJsonPath('meta.page', 2);
        $this->getJson(self::ENDPOINT.'?page=0')->assertUnprocessable();
    }

    public function test_only_active_verified_admins_can_manage_services(): void
    {
        $this->fromFrontend()->getJson(self::ENDPOINT)->assertUnauthorized();
        $this->actingAs(User::factory()->worker()->create())->getJson(self::ENDPOINT.'/workers')->assertForbidden();
        $this->actingAs(User::factory()->create())->postJson(self::ENDPOINT, $this->payload())->assertForbidden();
        $this->actingAs(User::factory()->admin()->create(['active' => false]))->getJson(self::ENDPOINT)->assertForbidden();
        $this->actingAs(User::factory()->admin()->unverified()->create())->getJson(self::ENDPOINT)->assertForbidden();
    }

    public function test_price_duration_description_and_category_are_validated(): void
    {
        $this->fromFrontend()->actingAs(User::factory()->admin()->create());

        foreach ([
            'price' => [0, -35000, 2.5, 2147483648, true, '35000'],
            'duration_min' => [45, 30.5],
            'description' => ['   ', str_repeat('a', 501)],
            'category_slug' => ['no-existe', str_repeat('a', 121), 25],
        ] as $field => $invalidValues) {
            foreach ($invalidValues as $value) {
                $this->postJson(self::ENDPOINT, $this->payload([$field => $value]))
                    ->assertUnprocessable()->assertJsonValidationErrors($field);
            }
        }

        $this->assertDatabaseCount('services', 0);

        $this->postJson(self::ENDPOINT, $this->payload(['description' => str_repeat('a', 501)]))
            ->assertJsonPath('message', 'La descripción admite máximo 500 caracteres.');
        $this->postJson(self::ENDPOINT, $this->payload(['description' => str_repeat('a', 500)]))->assertCreated();
    }

    public function test_worker_options_and_assignments_are_audited_without_changing_retained_assignments(): void
    {
        $firstEditor = User::factory()->admin()->create();
        $secondEditor = User::factory()->admin()->create();
        $valentina = $this->worker(User::factory()->worker()->create(['name' => 'Valentina']));
        $mateo = $this->worker(User::factory()->worker()->create(['name' => 'Mateo']));
        $inactive = $this->worker(User::factory()->worker()->create(['active' => false]));
        $client = $this->worker(User::factory()->create());

        $this->fromFrontend()->actingAs($firstEditor)->getJson(self::ENDPOINT.'/workers')
            ->assertOk()->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.id', $mateo->id)->assertJsonPath('data.0.worker_type.name', 'Barbero')
            ->assertJsonPath('data.1.id', $valentina->id)->assertJsonMissingPath('data.0.email');

        foreach ([$inactive->id, $client->id, (string) Str::uuid7()] as $invalid) {
            $this->postJson(self::ENDPOINT, $this->payload(['worker_ids' => [$invalid]]))
                ->assertUnprocessable()->assertJsonValidationErrors('worker_ids');
        }
        $this->postJson(self::ENDPOINT, $this->payload(['worker_ids' => [$mateo->id, strtoupper($mateo->id)]]))
            ->assertUnprocessable()->assertJsonValidationErrors('worker_ids.1');

        $created = $this->postJson(self::ENDPOINT, $this->payload(['worker_ids' => [strtoupper($valentina->id)]]))
            ->assertCreated()
            ->assertJsonPath('data.worker_ids', [$valentina->id])
            ->assertJsonPath('data.workers.0.assignment.updated_by', $firstEditor->id);
        $reference = $created->json('data.reference');
        $id = Service::query()->where('reference', $reference)->value('id');
        $savedAssignment = DB::table('service_worker')->where('service_id', $id)->first();

        $this->travel(1)->minute();
        $this->actingAs($secondEditor)->putJson(self::ENDPOINT.'/'.$reference, $this->edit($reference, ['worker_ids' => [$valentina->id, $mateo->id]]))
            ->assertOk()->assertJsonPath('data.updated_by', $secondEditor->id)->assertJsonCount(2, 'data.workers');
        $this->assertDatabaseHas('service_worker', (array) $savedAssignment);
        $this->assertDatabaseHas('service_worker', ['service_id' => $id, 'worker_id' => $mateo->id, 'updated_by' => $secondEditor->id]);

        $mateo->user->forceFill(['active' => false])->save();
        $this->putJson(self::ENDPOINT.'/'.$reference, $this->edit($reference))->assertOk()->assertJsonCount(2, 'data.workers');
        $this->putJson(self::ENDPOINT.'/'.$reference, $this->edit($reference, ['worker_ids' => [$mateo->id]]))->assertOk()
            ->assertJsonPath('data.worker_ids', [$mateo->id])->assertJsonPath('data.workers.0.assignable', false);
        $this->putJson(self::ENDPOINT.'/'.$reference, $this->edit($reference, ['worker_ids' => []]))->assertOk()
            ->assertJsonPath('data.worker_ids', []);
        $this->assertDatabaseCount('service_worker', 0);
    }

    public function test_photos_are_converted_replaced_and_removed_and_failed_updates_leave_the_old_photo(): void
    {
        $disk = Storage::fake('s3');
        $this->fromFrontend()->actingAs(User::factory()->admin()->create())->withHeader('Accept', 'application/json');
        $worker = $this->worker(User::factory()->worker()->create());
        $created = $this->post(self::ENDPOINT, $this->payload([
            'active' => '1', 'featured' => '1', 'image' => UploadedFile::fake()->image('corte.jpg', 1200, 900),
            'worker_ids' => [$worker->id],
        ]))->assertCreated()->assertJsonPath('data.worker_ids', [$worker->id])->assertJsonPath('data.featured', true);
        $reference = $created->json('data.reference');
        $id = Service::query()->where('reference', $reference)->value('id');
        $firstPath = Service::query()->findOrFail($id)->image_path;
        $disk->assertExists($firstPath);
        [$width, $height, $format] = getimagesizefromstring($disk->get($firstPath));
        $this->assertSame([800, 600, IMAGETYPE_WEBP], [$width, $height, $format]);
        $this->assertStringEndsWith('.webp', $created->json('data.image_url'));

        $url = self::ENDPOINT.'/'.$reference;
        $this->post($url, $this->edit($reference, [
            '_method' => 'PUT', 'active' => '1', 'image' => UploadedFile::fake()->image('falla.png'),
            'worker_ids' => [(string) Str::uuid7()],
        ]))->assertUnprocessable();
        $this->assertSame([$firstPath], $disk->allFiles('services'));
        $this->assertDatabaseHas('service_worker', ['service_id' => $id, 'worker_id' => $worker->id]);
        $this->assertDatabaseHas('services', ['id' => $id, 'image_path' => $firstPath]);

        $this->post($url, $this->edit($reference, [
            '_method' => 'PUT', 'active' => '1', 'featured' => '0', 'image' => UploadedFile::fake()->image('nuevo.png'), 'worker_ids' => '[]',
        ]))->assertOk()->assertJsonPath('data.worker_ids', [])->assertJsonPath('data.featured', false);
        $secondPath = Service::query()->findOrFail($id)->image_path;
        $disk->assertExists($secondPath);
        $disk->assertMissing($firstPath);

        $this->putJson($url, $this->edit($reference, ['remove_image' => true]))->assertOk()->assertJsonPath('data.image_url', null);
        $disk->assertMissing($secondPath);

        foreach ([UploadedFile::fake()->create('archivo.pdf'), UploadedFile::fake()->image('grande.png')->size(10241)] as $invalid) {
            $this->post(self::ENDPOINT, $this->payload(['active' => '1', 'image' => $invalid]))
                ->assertUnprocessable()->assertJsonValidationErrors('image');
        }
        $this->assertSame([], $disk->allFiles('services'));
    }

    public function test_an_edit_based_on_an_older_version_is_rejected_without_changes(): void
    {
        $disk = Storage::fake('s3');
        $this->fromFrontend()->actingAs(User::factory()->admin()->create());
        $reference = $this->postJson(self::ENDPOINT, $this->payload())->assertCreated()->json('data.reference');
        $url = self::ENDPOINT.'/'.$reference;

        $this->putJson($url, $this->payload(['price' => 38000]))->assertUnprocessable()
            ->assertJsonPath('message', 'Recarga la página para consultar la versión del servicio.');
        $this->putJson($url, $this->payload(['price' => 40000, 'expected_version' => 1]))->assertOk()
            ->assertJsonPath('data.version', 2);

        $this->putJson($url, $this->payload(['active' => false, 'expected_version' => 1]))->assertConflict()
            ->assertJsonPath('message', 'Alguien más cambió este servicio. Revisa los datos actuales y vuelve a guardar.');
        $this->withHeader('Accept', 'application/json')->post($url, $this->payload([
            '_method' => 'PUT', 'expected_version' => '1', 'image' => UploadedFile::fake()->image('anterior.png'),
        ]))->assertConflict();

        $this->assertDatabaseHas('services', ['reference' => $reference, 'price' => 40000, 'active' => true, 'version' => 2, 'image_path' => null]);
        $this->assertSame([], $disk->allFiles());
    }

    private function edit(string $reference, array $overrides = []): array
    {
        $version = Service::query()->where('reference', $reference)->value('version');

        return $this->payload(array_replace(['expected_version' => $version], $overrides));
    }

    private function payload(array $overrides = []): array
    {
        return array_replace([
            'name' => 'Corte infantil',
            'description' => 'Corte de cabello para niños.',
            'price' => 35000,
            'duration_min' => 30,
            'active' => true,
        ], $overrides);
    }

    private function worker(User $user): Worker
    {
        return Worker::query()->forceCreate([
            'user_id' => $user->id,
            'worker_type_id' => DB::table('worker_types')->where('code', 'barber')->value('id'),
        ]);
    }
}
