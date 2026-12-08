<?php

namespace Tests\Feature\Api\Business;

use App\Models\Business;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ManageBusinessTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->fromFrontend();
    }

    private function payload(array $overrides = []): array
    {
        return [
            'address' => 'Calle 5 #20-30, Cali',
            'latitude' => 3.45,
            'longitude' => -76.53,
            'google_place_id' => '',
            'hours' => 'Lunes a domingo, 8:00 am a 8:00 pm',
            'phone' => '602 555 1234',
            'whatsapp' => '+57 300 123 4567',
            'instagram' => '@kortesitos.cali',
            'tiktok' => '@kortesitos_tk',
            'facebook_url' => 'https://www.facebook.com/kortesitoskids',
            'description' => 'Nueva descripción.',
            'mission' => 'Nueva misión.',
            'vision' => 'Nueva visión.',
            'assets' => true,
            ...$overrides,
        ];
    }

    public function test_admin_reads_the_business_even_when_hidden(): void
    {
        Business::current()->update(['assets' => false]);

        $this->actingAs(User::factory()->admin()->create())->getJson('/api/admin/business')
            ->assertOk()
            ->assertJsonPath('data.assets', false);
    }

    public function test_admin_updates_the_business_and_is_saved_as_editor(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->putJson('/api/admin/business', $this->payload())
            ->assertOk()
            ->assertJsonPath('message', 'Datos del negocio guardados.')
            ->assertJsonPath('data.hours', 'Lunes a domingo, 8:00 am a 8:00 pm')
            ->assertJsonPath('data.whatsapp', '573001234567')
            ->assertJsonPath('data.instagram', 'kortesitos.cali')
            ->assertJsonPath('data.tiktok', 'kortesitos_tk')
            ->assertJsonPath('data.tiktok_url', 'https://www.tiktok.com/@kortesitos_tk')
            ->assertJsonPath('data.facebook_url', 'https://www.facebook.com/kortesitoskids')
            ->assertJsonPath('data.google_place_id', null);

        $business = Business::current();
        $this->assertSame('Calle 5 #20-30, Cali', $business->address);
        $this->assertSame($admin->id, $business->user_id);
    }

    public function test_the_public_sees_the_change(): void
    {
        $this->actingAs(User::factory()->admin()->create())->putJson('/api/admin/business', $this->payload());

        $this->getJson('/api/business')->assertOk()->assertJsonPath('data.address', 'Calle 5 #20-30, Cali');
    }

    public function test_admin_can_hide_the_business_from_the_public(): void
    {
        $this->actingAs(User::factory()->admin()->create())
            ->putJson('/api/admin/business', $this->payload(['assets' => false]))
            ->assertOk();

        $this->assertFalse(Business::current()->assets);
    }

    public function test_invalid_data_is_rejected_by_field(): void
    {
        $this->actingAs(User::factory()->admin()->create())
            ->putJson('/api/admin/business', $this->payload(['hours' => '', 'whatsapp' => '123', 'latitude' => 200]))
            ->assertUnprocessable()
            ->assertJsonPath('code', 422)
            ->assertJsonPath('message', 'La latitud debe estar entre -90 y 90.')
            ->assertJsonPath('errors.hours.0', 'Escribe el horario.')
            ->assertJsonValidationErrors(['hours', 'whatsapp', 'latitude']);
    }

    public function test_facebook_only_accepts_facebook_addresses(): void
    {
        $admin = User::factory()->admin()->create();
        $message = 'Escribe la dirección completa de la página de Facebook, que empiece por https://www.facebook.com/.';

        foreach (['https://www.tiktok.com/@otro', 'facebook.com/kortesitos', 'kortesitoskids'] as $address) {
            $this->actingAs($admin)
                ->putJson('/api/admin/business', $this->payload(['facebook_url' => $address]))
                ->assertUnprocessable()
                ->assertJsonPath('errors.facebook_url.0', $message);
        }
    }

    public function test_social_networks_can_be_left_empty(): void
    {
        $this->actingAs(User::factory()->admin()->create())
            ->putJson('/api/admin/business', $this->payload(['tiktok' => '', 'facebook_url' => '']))
            ->assertOk()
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

        $this->assertNull(Business::current()->user_id);
    }
}
