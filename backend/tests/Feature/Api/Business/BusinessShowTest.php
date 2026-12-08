<?php

namespace Tests\Feature\Api\Business;

use App\Models\Business;
use Illuminate\Foundation\Testing\RefreshDatabase;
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
            ->assertJsonPath('data.hours', "Lunes a sábado: 9:00 am a 7:00 pm\nDomingos: 9:00 am a 5:00 pm\nFestivos: por confirmar")
            ->assertJsonPath('data.whatsapp_url', 'https://wa.me/573044505010')
            ->assertJsonPath('data.instagram_url', 'https://www.instagram.com/kortesitoskidspeluqueria/')
            ->assertJsonPath('data.tiktok_url', 'https://www.tiktok.com/@kortesitoskids1')
            ->assertJsonPath('data.facebook_url', 'https://www.facebook.com/profile.php?id=100078459033698')
            ->assertJsonStructure(['data' => [
                'address', 'latitude', 'longitude', 'google_place_id', 'hours', 'phone', 'whatsapp',
                'instagram', 'tiktok', 'facebook_url', 'description', 'mission', 'vision', 'assets',
            ]]);
    }

    public function test_social_links_are_empty_when_not_set(): void
    {
        Business::current()->update(['tiktok' => null, 'facebook_url' => null]);

        $this->getJson('/api/business')
            ->assertOk()
            ->assertJsonPath('data.tiktok_url', null)
            ->assertJsonPath('data.facebook_url', null);
    }

    public function test_hidden_business_information_is_not_public(): void
    {
        Business::current()->update(['assets' => false]);

        $this->getJson('/api/business')
            ->assertNotFound()
            ->assertJsonPath('success', false)
            ->assertJsonPath('message', 'No encontramos lo que buscas.');
    }

    public function test_instagram_link_is_empty_without_a_user(): void
    {
        Business::current()->update(['instagram' => null]);

        $this->getJson('/api/business')->assertOk()->assertJsonPath('data.instagram_url', null);
    }
}
