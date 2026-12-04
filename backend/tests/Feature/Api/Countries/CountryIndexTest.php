<?php

namespace Tests\Feature\Api\Countries;

use App\Models\Country;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CountryIndexTest extends TestCase
{
    use RefreshDatabase;

    public function test_anyone_lists_the_active_countries_ordered_by_name(): void
    {
        $response = $this->getJson('/api/countries')
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('code', 200)
            ->assertJsonCount(9, 'data')
            ->assertJsonPath('data.0.name', 'Argentina');

        $colombia = collect($response->json('data'))->firstWhere('iso_code', 'CO');
        $this->assertSame([
            'name' => 'Colombia',
            'iso_code' => 'CO',
            'dial_code' => '+57',
            'min_digits' => 10,
            'max_digits' => 10,
        ], collect($colombia)->except('id')->all());
    }

    public function test_an_inactive_country_is_not_listed(): void
    {
        Country::query()->where('iso_code', 'VE')->update(['active' => false]);

        $response = $this->getJson('/api/countries')->assertOk()->assertJsonCount(8, 'data');

        $this->assertNotContains('VE', array_column($response->json('data'), 'iso_code'));
    }
}
