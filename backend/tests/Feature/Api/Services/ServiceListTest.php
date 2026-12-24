<?php

namespace Tests\Feature\Api\Services;

use App\Models\Category;
use App\Models\Service;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ServiceListTest extends TestCase
{
    use RefreshDatabase;

    private const ENDPOINT = '/api/admin/services';

    public function test_list_filters_by_name_or_reference_state_and_category(): void
    {
        $this->catalog();
        $this->fromFrontend()->actingAs(User::factory()->admin()->create());

        $this->assertNames('?search=CORTE', ['Corte bob', 'Corte clasico']);
        $this->assertNames('?search=srv-00000003', ['Trenza francesa']);
        $this->assertNames('?search=e%25b', []);
        $this->assertNames('?search=e_b', []);
        $this->assertNames('?status=visible', ['Corte bob', 'Trenza francesa']);
        $this->assertNames('?status=hidden', ['Corte clasico', 'Peinado libre']);
        $this->assertNames('?status=featured', ['Corte bob', 'Peinado libre']);
        $this->assertNames('?category=cortes', ['Corte bob', 'Corte clasico']);
        $this->assertNames('?category=cortes&status=visible&search=bob', ['Corte bob']);
        $this->assertNames('?uncategorized=1', ['Peinado libre']);
        $this->assertNames('?uncategorized=1&category=cortes', ['Peinado libre']);
        $this->assertNames('?category=no-existe', []);

        $this->getJson(self::ENDPOINT.'?status=visible')->assertJsonPath('meta.total', 2);
    }

    public function test_list_shows_who_updated_each_service_last(): void
    {
        $this->catalog();
        $luis = User::factory()->admin()->create(['name' => 'Luis Pérez']);
        Service::query()->where('reference', 'SRV-00000001')->update(['updated_by' => $luis->id]);
        $this->fromFrontend()->actingAs(User::factory()->admin()->create());

        $services = collect($this->getJson(self::ENDPOINT.'?category=cortes')->assertOk()->json('data'))->keyBy('reference');

        $this->assertSame('Luis Pérez', $services['SRV-00000001']['updated_by_user']['name']);
        $this->assertArrayHasKey('updated_by_user', $services['SRV-00000002']);
        $this->assertNull($services['SRV-00000002']['updated_by_user']);
    }

    public function test_list_filters_are_validated(): void
    {
        $this->fromFrontend()->actingAs(User::factory()->admin()->create());

        $this->getJson(self::ENDPOINT.'?status=otro')->assertUnprocessable()
            ->assertJsonPath('message', 'El filtro de estado no es válido.');
        $this->getJson(self::ENDPOINT.'?search='.str_repeat('a', 121))->assertUnprocessable()
            ->assertJsonPath('message', 'La búsqueda admite máximo 120 caracteres.');
        $this->getJson(self::ENDPOINT.'?uncategorized=quizas')->assertUnprocessable()
            ->assertJsonValidationErrors('uncategorized');
    }

    public function test_counts_summarize_every_service(): void
    {
        $this->fromFrontend()->actingAs(User::factory()->admin()->create());
        $this->getJson(self::ENDPOINT.'/counts')->assertOk()
            ->assertJsonPath('data', ['total' => 0, 'visible' => 0, 'hidden' => 0, 'featured' => 0]);

        $this->catalog();
        $this->getJson(self::ENDPOINT.'/counts')->assertOk()
            ->assertJsonPath('data', ['total' => 4, 'visible' => 2, 'hidden' => 2, 'featured' => 2]);
    }

    public function test_only_admins_can_read_the_counts(): void
    {
        $this->fromFrontend()->getJson(self::ENDPOINT.'/counts')->assertUnauthorized();
        $this->actingAs(User::factory()->worker()->create())->getJson(self::ENDPOINT.'/counts')->assertForbidden();
        $this->actingAs(User::factory()->create())->getJson(self::ENDPOINT.'/counts')->assertForbidden();
    }

    private function assertNames(string $query, array $names): void
    {
        $response = $this->getJson(self::ENDPOINT.$query)->assertOk();
        $this->assertSame($names, array_column($response->json('data'), 'name'));
    }

    private function catalog(): void
    {
        $cortes = Category::query()->forceCreate(['name' => 'Cortes', 'slug' => 'cortes', 'active' => true]);
        $trenzas = Category::query()->forceCreate(['name' => 'Trenzas', 'slug' => 'trenzas', 'active' => true]);

        foreach ([
            ['Corte bob', 'SRV-00000001', $cortes->id, true, true],
            ['Corte clasico', 'SRV-00000002', $cortes->id, false, false],
            ['Trenza francesa', 'SRV-00000003', $trenzas->id, true, false],
            ['Peinado libre', 'SRV-00000004', null, false, true],
        ] as [$name, $reference, $category, $active, $featured]) {
            Service::query()->forceCreate([
                'name' => $name,
                'slug' => str($name)->slug()->value(),
                'reference' => $reference,
                'category_id' => $category,
                'price' => 30000,
                'duration_min' => 30,
                'active' => $active,
                'featured' => $featured,
            ]);
        }
    }
}
