<?php

namespace Tests\Feature\Api\Business;

use App\Models\Business;
use App\Models\Country;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class ManageBusinessTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->fromFrontend();
    }

    private function countryId(string $isoCode): int
    {
        return Country::query()->where('iso_code', $isoCode)->value('id');
    }

    private function payload(array $overrides = []): array
    {
        return [
            'address' => 'Calle 5 #20-30, Cali',
            'latitude' => 3.45,
            'longitude' => -76.53,
            'google_place_id' => '',
            'phone_country_id' => $this->countryId('CO'),
            'phone' => '602 555 1234',
            'whatsapp_country_id' => $this->countryId('CO'),
            'whatsapp' => '300 123 4567',
            'instagram_url' => 'https://www.instagram.com/kortesitos.cali/?igsh=abc123',
            'tiktok_url' => 'https://www.tiktok.com/@kortesitos_tk?is_from_webapp=1&sender_device=pc',
            'facebook_url' => 'https://www.facebook.com/kortesitoskids',
            'description' => 'Nueva descripción.',
            'mission' => 'Nueva misión.',
            'vision' => 'Nueva visión.',
            'is_visible' => true,
            ...$overrides,
        ];
    }

    public function test_admin_reads_the_business_even_when_hidden(): void
    {
        Business::current()->update(['is_visible' => false]);

        $this->actingAs(User::factory()->admin()->create())->getJson('/api/admin/business')
            ->assertOk()
            ->assertJsonPath('data.is_visible', false);
    }

    public function test_admin_updates_the_business_and_is_saved_as_editor(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->putJson('/api/admin/business', $this->payload())
            ->assertOk()
            ->assertJsonPath('message', 'Datos del negocio guardados.')
            ->assertJsonCount(7, 'data.hours')
            ->assertJsonPath('data.phone.number', '6025551234')
            ->assertJsonPath('data.phone.dial_code', '+57')
            ->assertJsonPath('data.phone_url', 'tel:+576025551234')
            ->assertJsonPath('data.whatsapp.number', '3001234567')
            ->assertJsonPath('data.whatsapp.dial_code', '+57')
            ->assertJsonPath('data.whatsapp_url', 'https://wa.me/573001234567')
            ->assertJsonPath('data.instagram_url', 'https://www.instagram.com/kortesitos.cali/')
            ->assertJsonPath('data.tiktok_url', 'https://www.tiktok.com/@kortesitos_tk')
            ->assertJsonPath('data.facebook_url', 'https://www.facebook.com/kortesitoskids')
            ->assertJsonPath('data.google_place_id', null);

        $business = Business::current();
        $this->assertSame('Calle 5 #20-30, Cali', $business->address);
        $this->assertSame($admin->id, $business->updated_by);
    }

    public function test_the_public_sees_the_change(): void
    {
        $this->actingAs(User::factory()->admin()->create())->putJson('/api/admin/business', $this->payload());

        $this->getJson('/api/business')->assertOk()->assertJsonPath('data.address', 'Calle 5 #20-30, Cali');
    }

    public function test_admin_can_hide_the_business_from_the_public(): void
    {
        $this->actingAs(User::factory()->admin()->create())
            ->putJson('/api/admin/business', $this->payload(['is_visible' => false]))
            ->assertOk();

        $this->assertFalse(Business::current()->is_visible);
    }

    public function test_invalid_data_is_rejected_by_field(): void
    {
        $this->actingAs(User::factory()->admin()->create())
            ->putJson('/api/admin/business', $this->payload(['address' => '', 'whatsapp' => '123', 'latitude' => 200]))
            ->assertUnprocessable()
            ->assertJsonPath('code', 422)
            ->assertJsonPath('message', 'Escribe la dirección.')
            ->assertJsonPath('errors.latitude.0', 'La latitud debe estar entre -90 y 90.')
            ->assertJsonPath('errors.whatsapp.0', 'El número de Colombia tiene 10 dígitos.')
            ->assertJsonValidationErrors(['address', 'whatsapp', 'latitude']);
    }

    public function test_the_old_hours_text_is_ignored(): void
    {
        $this->actingAs(User::factory()->admin()->create())
            ->putJson('/api/admin/business', $this->payload(['hours' => 'Lunes a domingo, 8:00 am a 8:00 pm']))
            ->assertOk()
            ->assertJsonPath('data.hours.0.opens_at', '09:00');

        $this->assertSame(7, Business::current()->hours()->count());
    }

    public function test_admin_sees_every_special_date_including_past_ones(): void
    {
        $this->travelTo(Carbon::parse('2026-12-01 15:00:00', 'UTC'));
        $business = Business::current();
        $business->specialDates()->create(['date' => '2027-03-21', 'reason' => 'Lejano']);
        $business->specialDates()->create(['date' => '2026-11-20', 'reason' => 'Pasado']);

        $response = $this->actingAs(User::factory()->admin()->create())->getJson('/api/admin/business')
            ->assertOk()
            ->assertJsonPath('data.special_dates.0.date', '2026-11-20');

        $this->assertSame(['Pasado', 'Lejano'], $response->json('data.special_dates.*.reason'));
        $this->assertNotNull($response->json('data.hours_updated_at'));
    }

    public function test_whatsapp_uses_an_available_country_like_the_clients(): void
    {
        $admin = User::factory()->admin()->create();
        Country::query()->where('iso_code', 'VE')->update(['active' => false]);

        $this->actingAs($admin)
            ->putJson('/api/admin/business', $this->payload(['whatsapp_country_id' => null]))
            ->assertUnprocessable()
            ->assertJsonPath('errors.whatsapp_country_id.0', 'Elige el país del WhatsApp.');

        $this->actingAs($admin)
            ->putJson('/api/admin/business', $this->payload(['whatsapp_country_id' => $this->countryId('VE')]))
            ->assertUnprocessable()
            ->assertJsonPath('errors.whatsapp_country_id.0', 'Ese país no está disponible.');

        $this->actingAs($admin)
            ->putJson('/api/admin/business', $this->payload(['whatsapp' => '300 ABC 4567']))
            ->assertUnprocessable()
            ->assertJsonPath('errors.whatsapp.0', 'Escribe solo los números del WhatsApp.');

        $this->actingAs($admin)
            ->putJson('/api/admin/business', $this->payload(['whatsapp_country_id' => $this->countryId('EC'), 'whatsapp' => '99 123 4567']))
            ->assertOk()
            ->assertJsonPath('data.whatsapp.iso_code', 'EC')
            ->assertJsonPath('data.whatsapp_url', 'https://wa.me/593991234567');
    }

    public function test_the_phone_has_a_country_and_its_digits_like_the_whatsapp(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->putJson('/api/admin/business', $this->payload(['phone_country_id' => null]))
            ->assertUnprocessable()
            ->assertJsonPath('message', 'Elige el país del teléfono.');

        $this->actingAs($admin)
            ->putJson('/api/admin/business', $this->payload(['phone' => 'llámanos']))
            ->assertUnprocessable()
            ->assertJsonPath('errors.phone.0', 'Escribe solo los números del teléfono.');

        $this->actingAs($admin)
            ->putJson('/api/admin/business', $this->payload(['phone' => '602 555 123']))
            ->assertUnprocessable()
            ->assertJsonPath('errors.phone.0', 'El número de Colombia tiene 10 dígitos.');

        $this->actingAs($admin)
            ->putJson('/api/admin/business', $this->payload(['phone_country_id' => $this->countryId('EC'), 'phone' => '(2) 123-4567']))
            ->assertOk()
            ->assertJsonPath('data.phone.iso_code', 'EC')
            ->assertJsonPath('data.phone.number', '21234567')
            ->assertJsonPath('data.phone_url', 'tel:+59321234567');
    }

    public function test_each_social_field_only_accepts_its_own_network(): void
    {
        $admin = User::factory()->admin()->create();
        $cases = [
            'instagram_url' => ['https://www.tiktok.com/@otro', 'instagram.com/kortesitos', '@kortesitos', 'del perfil de Instagram, que empiece por https://www.instagram.com/'],
            'tiktok_url' => ['https://www.instagram.com/otro/', 'https://www.tiktok.com/kortesitos', 'kortesitos', 'del perfil de TikTok, que empiece por https://www.tiktok.com/@'],
            'facebook_url' => ['https://www.tiktok.com/@otro', 'facebook.com/kortesitos', 'kortesitoskids', 'de la página de Facebook, que empiece por https://www.facebook.com/'],
        ];

        foreach ($cases as $field => [$wrongNetwork, $withoutHttps, $plainText, $where]) {
            foreach ([$wrongNetwork, $withoutHttps, $plainText] as $address) {
                $this->actingAs($admin)
                    ->putJson('/api/admin/business', $this->payload([$field => $address]))
                    ->assertUnprocessable()
                    ->assertJsonPath("errors.{$field}.0", "Escribe la dirección completa {$where}.");
            }
        }
    }

    public function test_the_google_place_id_only_accepts_the_identifier(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->putJson('/api/admin/business', $this->payload(['google_place_id' => 'https://maps.app.goo.gl/abc123']))
            ->assertUnprocessable()
            ->assertJsonPath('errors.google_place_id.0', 'Pega solo el identificador de Google Maps (empieza por ChIJ…), no la dirección de Maps.');

        $this->actingAs($admin)
            ->putJson('/api/admin/business', $this->payload(['google_place_id' => ' ChIJT9dRqV2hMI4Rm1NtmoBK7JM ']))
            ->assertOk()
            ->assertJsonPath('data.google_place_id', 'ChIJT9dRqV2hMI4Rm1NtmoBK7JM');
    }

    public function test_social_networks_can_be_left_empty(): void
    {
        $this->actingAs(User::factory()->admin()->create())
            ->putJson('/api/admin/business', $this->payload(['instagram_url' => '', 'tiktok_url' => '', 'facebook_url' => '']))
            ->assertOk()
            ->assertJsonPath('data.instagram_url', null)
            ->assertJsonPath('data.tiktok_url', null)
            ->assertJsonPath('data.facebook_url', null);
    }

    public function test_guest_is_asked_to_log_in(): void
    {
        $this->putJson('/api/admin/business', $this->payload())->assertUnauthorized();
        $this->getJson('/api/admin/business')->assertUnauthorized();
    }

    public function test_worker_and_client_cannot_manage_the_business(): void
    {
        $this->actingAs(User::factory()->worker()->create())
            ->putJson('/api/admin/business', $this->payload())
            ->assertForbidden();

        $this->actingAs(User::factory()->create())
            ->getJson('/api/admin/business')
            ->assertForbidden();

        $this->assertSame('Cra. 80 #10a-10, Cali, Valle del Cauca', Business::current()->address);
    }

    public function test_deleting_the_editor_keeps_the_business(): void
    {
        $admin = User::factory()->admin()->create();
        $this->actingAs($admin)->putJson('/api/admin/business', $this->payload());

        $admin->delete();

        $this->assertNull(Business::current()->updated_by);
    }
}
