<?php

namespace Tests\Feature\Api\Business;

use App\Models\Business;
use App\Models\Country;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class BusinessShowTest extends TestCase
{
    use RefreshDatabase;

    public function test_anyone_reads_the_business_information(): void
    {
        $this->getJson('/api/business')
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('code', 200)
            ->assertJsonPath('data.address', 'Cra. 80 #10a-10, Cali, Valle del Cauca')
            ->assertJsonCount(7, 'data.hours')
            ->assertJsonPath('data.hours.0', ['weekday' => 1, 'opens_at' => '09:00', 'closes_at' => '19:00'])
            ->assertJsonPath('data.hours.5', ['weekday' => 6, 'opens_at' => '09:00', 'closes_at' => '19:00'])
            ->assertJsonPath('data.hours.6', ['weekday' => 7, 'opens_at' => '09:00', 'closes_at' => '17:00'])
            ->assertJsonPath('data.special_dates', [])
            ->assertJsonPath('data.phone', ['country_id' => Country::query()->where('iso_code', 'CO')->value('id'), 'iso_code' => 'CO', 'dial_code' => '+57', 'number' => '3044505010'])
            ->assertJsonPath('data.phone_url', 'tel:+573044505010')
            ->assertJsonPath('data.whatsapp.iso_code', 'CO')
            ->assertJsonPath('data.whatsapp.number', '3044505010')
            ->assertJsonPath('data.whatsapp_url', 'https://wa.me/573044505010')
            ->assertJsonPath('data.instagram_url', 'https://www.instagram.com/kortesitoskidspeluqueria/')
            ->assertJsonPath('data.tiktok_url', 'https://www.tiktok.com/@kortesitoskids1')
            ->assertJsonPath('data.facebook_url', 'https://www.facebook.com/profile.php?id=100078459033698')
            ->assertJsonStructure(['data' => [
                'address', 'latitude', 'longitude', 'google_place_id', 'hours', 'hours_updated_at', 'special_dates', 'phone', 'phone_url', 'whatsapp',
                'instagram_url', 'tiktok_url', 'facebook_url', 'description', 'mission', 'vision', 'is_visible',
            ]]);
    }

    public function test_the_public_sees_only_the_special_dates_of_the_coming_month(): void
    {
        // 10:00 pm on 1 December in Bogotá is already 2 December in UTC.
        $this->travelTo(Carbon::parse('2026-12-02 03:00:00', 'UTC'));
        $business = Business::current();
        $business->specialDates()->create(['date' => '2026-11-30', 'reason' => 'Ayer']);
        $business->specialDates()->create(['date' => '2026-12-01', 'reason' => 'Hoy']);
        $business->specialDates()->create(['date' => '2026-12-24', 'reason' => 'Nochebuena', 'opens_at' => '09:00', 'closes_at' => '15:00']);
        $business->specialDates()->create(['date' => '2026-12-31', 'reason' => 'Fin de año']);
        $business->specialDates()->create(['date' => '2027-01-01', 'reason' => 'Año Nuevo']);

        $response = $this->getJson('/api/business')
            ->assertOk()
            ->assertJsonPath('data.special_dates.1.date', '2026-12-24')
            ->assertJsonPath('data.special_dates.1.opens_at', '09:00')
            ->assertJsonPath('data.special_dates.1.closes_at', '15:00')
            ->assertJsonPath('data.special_dates.0.opens_at', null);

        $this->assertSame(['Hoy', 'Nochebuena', 'Fin de año'], $response->json('data.special_dates.*.reason'));
    }

    public function test_social_links_are_empty_when_not_set(): void
    {
        Business::current()->update(['instagram_url' => null, 'tiktok_url' => null, 'facebook_url' => null]);

        $this->getJson('/api/business')
            ->assertOk()
            ->assertJsonPath('data.instagram_url', null)
            ->assertJsonPath('data.tiktok_url', null)
            ->assertJsonPath('data.facebook_url', null);
    }

    public function test_hidden_business_information_is_not_public(): void
    {
        Business::current()->update(['is_visible' => false]);

        $this->getJson('/api/business')
            ->assertNotFound()
            ->assertJsonPath('success', false)
            ->assertJsonPath('message', 'No encontramos lo que buscas.');
    }
}
