<?php

namespace Tests\Feature\Api\Categories;

use App\Models\Category;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

class CategoryOrderTest extends TestCase
{
    use RefreshDatabase;

    private const ENDPOINT = '/api/admin/category-order';

    public function test_admin_saves_the_order_and_both_lists_follow_it(): void
    {
        $adults = $this->category('Adultos');
        $girls = $this->category('Niñas');
        $hidden = $this->category('Peinados', false);
        $editor = User::factory()->admin()->create();
        $adults->editor()->associate($editor)->save();
        $updatedAt = $adults->fresh()->updated_at;

        $this->fromFrontend()->actingAs(User::factory()->admin()->create())->putJson(self::ENDPOINT, [
            'slugs' => [$girls->slug, $hidden->slug, $adults->slug],
        ])->assertOk()
            ->assertJsonPath('message', 'Orden guardado.')
            ->assertJsonPath('data.*.slug', [$girls->slug, $hidden->slug, $adults->slug])
            ->assertJsonMissingPath('data.0.id')
            ->assertJsonMissingPath('data.0.position');

        $this->getJson('/api/admin/categories')->assertOk()
            ->assertJsonPath('data.*.slug', [$girls->slug, $hidden->slug, $adults->slug]);
        $this->getJson('/api/categories')->assertOk()
            ->assertJsonPath('data.*.slug', [$girls->slug, $adults->slug]);
        $this->assertDatabaseHas('categories', ['id' => $adults->id, 'position' => 3, 'updated_by' => $editor->id]);
        $this->assertEquals($updatedAt, $adults->fresh()->updated_at);
    }

    public function test_a_new_category_goes_last(): void
    {
        $girls = $this->category('Niñas');
        $boys = $this->category('Niños');

        $this->fromFrontend()->actingAs(User::factory()->admin()->create())
            ->putJson(self::ENDPOINT, ['slugs' => [$boys->slug, $girls->slug]])->assertOk();
        $this->postJson('/api/admin/categories', ['name' => 'Adultos', 'active' => true])->assertCreated();

        $this->getJson('/api/admin/categories')->assertOk()
            ->assertJsonPath('data.*.slug', [$boys->slug, $girls->slug, 'adultos']);
    }

    public function test_an_order_from_before_a_change_is_rejected_and_nothing_moves(): void
    {
        $adults = $this->category('Adultos');
        $girls = $this->category('Niñas');
        $this->fromFrontend()->actingAs(User::factory()->admin()->create());
        $message = 'Las categorías cambiaron. Revisa el orden e inténtalo de nuevo.';

        $this->putJson(self::ENDPOINT, ['slugs' => [$girls->slug]])
            ->assertConflict()->assertJsonPath('message', $message);
        $this->putJson(self::ENDPOINT, ['slugs' => [$girls->slug, $adults->slug, 'no-existe']])
            ->assertConflict()->assertJsonPath('message', $message);
        $this->putJson(self::ENDPOINT, ['slugs' => [$girls->slug, 'no-existe']])
            ->assertConflict()->assertJsonPath('message', $message);

        $this->assertDatabaseHas('categories', ['id' => $adults->id, 'position' => 1]);
        $this->assertDatabaseHas('categories', ['id' => $girls->id, 'position' => 2]);
    }

    public function test_the_order_is_validated(): void
    {
        $adults = $this->category('Adultos');
        $this->fromFrontend()->actingAs(User::factory()->admin()->create());

        $this->putJson(self::ENDPOINT, ['slugs' => []])
            ->assertUnprocessable()->assertJsonPath('message', 'Envía el orden de las categorías.');
        $this->putJson(self::ENDPOINT, ['slugs' => [$adults->slug, $adults->slug]])
            ->assertUnprocessable()->assertJsonPath('message', 'Una categoría aparece dos veces en el orden.');
        $this->putJson(self::ENDPOINT, ['slugs' => [['adultos']]])
            ->assertUnprocessable()->assertJsonValidationErrors('slugs.0');
    }

    public function test_ordering_requires_an_admin(): void
    {
        $adults = $this->category('Adultos');
        $payload = ['slugs' => [$adults->slug]];

        $this->fromFrontend()->putJson(self::ENDPOINT, $payload)->assertUnauthorized();
        $this->actingAs(User::factory()->worker()->create())->putJson(self::ENDPOINT, $payload)->assertForbidden();
        $this->actingAs(User::factory()->create())->putJson(self::ENDPOINT, $payload)->assertForbidden();
    }

    private function category(string $name, bool $active = true): Category
    {
        $category = Category::query()->forceCreate(['name' => $name, 'slug' => Str::slug($name), 'active' => $active]);

        DB::table('services')->insert([
            'id' => (string) Str::uuid7(),
            'category_id' => $category->id,
            'name' => $name,
            'slug' => Str::slug($name),
            'reference' => 'SRV-'.strtoupper(Str::random(12)),
            'description' => 'Servicio de prueba.',
            'price' => 35000,
            'duration_min' => 30,
            'active' => true,
        ]);

        return $category;
    }
}
