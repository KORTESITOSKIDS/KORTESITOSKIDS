<?php

namespace Tests\Feature\Api\Inventory;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class MovementFiltersTest extends TestCase
{
    use InventoryTestHelpers;
    use RefreshDatabase;

    private const HISTORY = '/api/admin/inventory/movements';

    private User $other;

    private string $soda;

    private string $chips;

    // Ana (actAsAdmin) and Bruno register movements of two products on different days.
    private function scenario(): void
    {
        Carbon::setTestNow('2026-12-20 15:00:00');
        $this->actAsAdmin();
        $this->admin->update(['name' => 'Ana']);
        $this->soda = $this->createProduct(['initial_stock' => 20]);
        $this->chips = $this->createProduct(['name' => 'Papitas', 'initial_stock' => 20]);
        $this->move($this->soda, ['type' => 'sale', 'quantity' => 1, 'moved_on' => '2026-12-05']);

        $this->other = User::factory()->admin()->create(['name' => 'Bruno', 'avatar' => 'https://example.test/bruno.png']);
        $this->actingAs($this->other);
        $this->move($this->soda, ['type' => 'sale', 'quantity' => 2, 'moved_on' => '2026-12-10']);
        $this->move($this->chips, ['type' => 'adjustment', 'quantity' => 18, 'moved_on' => '2026-12-12']);
        $this->move($this->chips, ['type' => 'entry', 'quantity' => 5, 'unit_cost' => 2500, 'moved_on' => '2026-12-15']);
    }

    public function test_the_history_filters_by_product_person_type_and_dates(): void
    {
        $this->scenario();

        $this->getJson(self::HISTORY)->assertOk()->assertJsonPath('meta.total', 6);
        $this->getJson(self::HISTORY.'?product='.strtolower($this->soda))->assertJsonPath('meta.total', 3);
        $this->getJson(self::HISTORY.'?author='.strtoupper($this->other->id))
            ->assertJsonPath('meta.total', 3)
            ->assertJsonPath('data.0.snapshot.author', ['id' => $this->other->id, 'name' => 'Bruno', 'email' => $this->other->email]);
        $this->getJson(self::HISTORY.'?type=sale')->assertJsonPath('meta.total', 2);
        $this->getJson(self::HISTORY.'?from=2026-12-10&to=2026-12-12')
            ->assertJsonPath('meta.total', 2)
            ->assertJsonPath('data.0.moved_on', '2026-12-12')
            ->assertJsonPath('data.1.moved_on', '2026-12-10');
        $this->getJson(self::HISTORY.'?to=2026-12-05')->assertJsonPath('meta.total', 1);
        $this->getJson(self::HISTORY.'?author='.$this->other->id.'&type=sale&product='.$this->soda)
            ->assertJsonPath('meta.total', 1)
            ->assertJsonPath('data.0.quantity', -2);
    }

    public function test_a_product_page_filters_its_own_movements_only(): void
    {
        $this->scenario();

        $this->getJson("/api/admin/inventory/products/{$this->chips}/movements?author={$this->other->id}")
            ->assertJsonPath('meta.total', 2);
        $this->getJson("/api/admin/inventory/products/{$this->chips}/movements?type=sale")
            ->assertJsonPath('meta.total', 0);
    }

    public function test_invalid_filters_are_explained_in_spanish(): void
    {
        $this->scenario();

        $this->getJson(self::HISTORY.'?from=2026-12-15&to=2026-12-01')
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['to' => 'La fecha final no puede ser anterior a la inicial.']);
        $this->getJson(self::HISTORY.'?type=gift')->assertJsonValidationErrors(['type' => 'Elige un tipo de movimiento válido.']);
        $this->getJson(self::HISTORY.'?author=bruno')->assertJsonValidationErrors(['author' => 'Elige un responsable válido.']);
        $this->getJson(self::HISTORY.'?product=gaseosa')->assertJsonValidationErrors(['product' => 'Elige un producto válido.']);
        $this->getJson(self::HISTORY.'?from=15-12-2026')->assertJsonValidationErrors('from');
        $this->getJson(self::HISTORY.'?page=abc')->assertJsonValidationErrors(['page' => 'Elige una página válida.']);
        $this->getJson(self::HISTORY.'?page=0')->assertJsonValidationErrors(['page' => 'Elige una página válida.']);
        $this->getJson(self::HISTORY.'?type=')->assertJsonValidationErrors(['type' => 'Elige un tipo de movimiento válido.']);
    }

    public function test_the_person_in_charge_filter_lists_who_registered_movements(): void
    {
        $this->scenario();
        User::factory()->admin()->create(['name' => 'Carla']);

        $this->getJson(self::HISTORY.'/authors')
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0', ['id' => $this->admin->id, 'name' => 'Ana', 'avatar' => null])
            ->assertJsonPath('data.1.name', 'Bruno');

        $this->actingAs(User::factory()->worker()->create());
        $this->getJson(self::HISTORY.'/authors')->assertForbidden();
        $this->getJson(self::HISTORY.'?type=sale')->assertForbidden();
    }
}
