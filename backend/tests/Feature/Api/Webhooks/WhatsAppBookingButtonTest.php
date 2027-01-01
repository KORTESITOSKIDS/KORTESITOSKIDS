<?php

namespace Tests\Feature\Api\Webhooks;

use App\Models\Business;
use App\Models\Service;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class WhatsAppBookingButtonTest extends TestCase
{
    use RefreshDatabase;

    private const CLAUDE_URL = 'https://api.anthropic.com/v1/messages';

    private const COUNT_URL = self::CLAUDE_URL.'/count_tokens';

    private const META_URL = 'https://graph.facebook.com/v25.0/100000000001/messages';

    private const MAPS_URL = 'https://www.google.com/maps/dir/?api=1&destination=3.4%2C-76.5';

    private const WEBSITE = 'https://kortesitos.test';

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'app.frontend_url' => self::WEBSITE.'/',
            'services.whatsapp.pilot_enabled' => true,
            'services.whatsapp.test_recipients' => ['573000000001'],
            'services.whatsapp.phone_number_id' => '100000000001',
            'services.whatsapp.access_token' => 'pilot-test-access-token',
            'services.whatsapp.app_secret' => 'pilot-test-app-secret',
            'services.whatsapp.graph_version' => 'v25.0',
            'services.anthropic.whatsapp_pilot_enabled' => true,
            'services.anthropic.key' => 'pilot-test-claude-key',
            'services.anthropic.model' => 'claude-haiku-5-5',
            'services.anthropic.monthly_budget_usd' => '5',
        ]);

        Business::current()->update(['address' => 'Dirección de prueba', 'latitude' => 3.4, 'longitude' => -76.5, 'google_place_id' => null]);

        $this->service('Corte de flequillo', 15000);
        $this->service('Corte de flequillo para bebé', 15000);
        $this->service('Alisado', 90000, active: false);

        Http::preventStrayRequests();
    }

    public function test_a_booking_request_for_one_service_opens_the_booking_with_that_service(): void
    {
        $this->fakeClaudeAndMeta($this->toolUse([$this->bookingCall('Corte de flequillo')]));

        $this->customer('Quiero reservar un corte de flequillo')->assertNoContent(200);
        $this->work();

        $url = self::WEBSITE.'/book?service=corte-de-flequillo';
        $this->assertButtonSent("Corte de flequillo cuesta \$15.000 COP.\nToca «Reservar» para elegir peluquero, día y hora.", $url);
        $this->assertDatabaseHas('whatsapp_messages', [
            'author_type' => 'bot',
            'button_url' => $url,
            'button_label' => 'Reservar',
            'reply_status' => 'sent',
        ]);
    }

    public function test_several_matching_services_send_the_general_booking_button(): void
    {
        $this->fakeClaudeAndMeta($this->toolUse([$this->bookingCall('flequillo')]));

        $this->customer('Quiero reservar flequillo')->assertNoContent(200);
        $this->work();

        $this->assertButtonSent(
            "Encontré varios servicios:\n• Corte de flequillo: \$15.000 COP\n• Corte de flequillo para bebé: \$15.000 COP"
            ."\n\nToca «Reservar» y elige el que quieras.",
            self::WEBSITE.'/book',
        );
    }

    public function test_a_booking_request_without_a_service_sends_the_general_booking_button(): void
    {
        $this->fakeClaudeAndMeta([
            'stop_reason' => 'end_turn',
            'content' => [['type' => 'text', 'text' => 'BOOK']],
            'usage' => ['input_tokens' => 1000, 'output_tokens' => 5],
        ]);

        $this->customer('Quiero reservar')->assertNoContent(200);
        $this->work();

        $this->assertButtonSent('Puedes reservar tu cita aquí: eliges el servicio, el peluquero, el día y la hora.', self::WEBSITE.'/book');
    }

    public function test_a_hidden_or_unknown_service_sends_the_general_booking_button(): void
    {
        $this->fakeClaudeAndMeta($this->toolUse([$this->bookingCall('Alisado')]));

        $this->customer('Quiero reservar un alisado')->assertNoContent(200);
        $this->work();

        $this->assertButtonSent('No encontré ese servicio, pero puedes ver todos y reservar aquí.', self::WEBSITE.'/book');
    }

    public function test_booking_and_location_keep_one_button_and_the_map_link_in_the_text(): void
    {
        $this->fakeClaudeAndMeta($this->toolUse([
            $this->bookingCall('Corte de flequillo'),
            ['type' => 'tool_use', 'id' => 'toolu_business', 'name' => 'get_business_info', 'input' => ['topic' => 'location']],
        ]));

        $this->customer('Quiero reservar un corte de flequillo, ¿dónde están?')->assertNoContent(200);
        $this->work();

        $this->assertButtonSent(
            "Corte de flequillo cuesta \$15.000 COP.\nToca «Reservar» para elegir peluquero, día y hora."
            ."\n\nEstamos en Dirección de prueba.\nCómo llegar: ".self::MAPS_URL,
            self::WEBSITE.'/book?service=corte-de-flequillo',
        );
    }

    public function test_a_retried_send_keeps_the_booking_button(): void
    {
        $this->fakeClaudeAndMeta(
            $this->toolUse([$this->bookingCall('Corte de flequillo')]),
            Http::sequence()->push([], 429)->push(['messages' => [['id' => 'wamid.booking']]]),
        );

        $this->customer('Quiero reservar un corte de flequillo')->assertNoContent(200);
        $this->work();
        $this->travel(16)->seconds();
        $this->work();

        $sends = Http::recorded(fn (Request $request): bool => $request->url() === self::META_URL);
        $this->assertCount(2, $sends);
        foreach ($sends as [$request]) {
            $this->assertSame('Reservar', data_get($request->data(), 'interactive.action.parameters.display_text'));
        }
        $this->assertDatabaseHas('whatsapp_messages', ['author_type' => 'bot', 'button_label' => 'Reservar', 'reply_status' => 'sent']);
    }

    public function test_without_a_secure_website_address_no_booking_button_is_sent(): void
    {
        config(['app.frontend_url' => 'http://localhost:5173']);
        $this->fakeClaudeAndMeta($this->toolUse([$this->bookingCall('Corte de flequillo')]));

        $this->customer('Quiero reservar un corte de flequillo')->assertNoContent(200);
        $this->work();

        Http::assertSent(fn (Request $request): bool => $request->url() === self::META_URL
            && data_get($request->data(), 'type') === 'text'
            && data_get($request->data(), 'text.body') === "Corte de flequillo cuesta \$15.000 COP.\nPuedes reservar tu cita en nuestra página web.");
        $this->assertDatabaseHas('whatsapp_messages', ['author_type' => 'bot', 'button_url' => null, 'button_label' => null]);
    }

    private function service(string $name, int $price, bool $active = true): Service
    {
        return Service::forceCreate([
            'name' => $name,
            'reference' => 'SRV-'.Str::upper(Str::random(8)),
            'slug' => Str::slug($name),
            'price' => $price,
            'duration_min' => 30,
            'active' => $active,
        ]);
    }

    private function bookingCall(string $service): array
    {
        return ['type' => 'tool_use', 'id' => 'toolu_booking', 'name' => 'get_booking_link', 'input' => ['service' => $service]];
    }

    private function toolUse(array $calls): array
    {
        return ['stop_reason' => 'tool_use', 'content' => $calls, 'usage' => ['input_tokens' => 1000, 'output_tokens' => 40]];
    }

    private function fakeClaudeAndMeta(array $claudeResponse, mixed $metaResponse = null): void
    {
        Http::fake([
            self::COUNT_URL => Http::response(['input_tokens' => 1000]),
            self::CLAUDE_URL => Http::response($claudeResponse),
            self::META_URL => $metaResponse ?? Http::response(['messages' => [['id' => 'wamid.booking']]]),
        ]);
    }

    private function assertButtonSent(string $text, string $url): void
    {
        Http::assertSent(fn (Request $request): bool => $request->url() === self::META_URL
            && data_get($request->data(), 'type') === 'interactive'
            && data_get($request->data(), 'interactive.type') === 'cta_url'
            && data_get($request->data(), 'interactive.body.text') === $text
            && data_get($request->data(), 'interactive.action') === [
                'name' => 'cta_url',
                'parameters' => ['display_text' => 'Reservar', 'url' => $url],
            ]);
    }

    private function work(): void
    {
        $this->artisan('queue:work', ['connection' => 'whatsapp', '--once' => true, '--sleep' => 0])->assertSuccessful();
        $this->assertDatabaseCount('failed_jobs', 0);
    }

    private function customer(string $text): TestResponse
    {
        $body = json_encode([
            'object' => 'whatsapp_business_account',
            'entry' => [['changes' => [[
                'field' => 'messages',
                'value' => [
                    'metadata' => ['phone_number_id' => '100000000001'],
                    'messages' => [[
                        'from' => '573000000001',
                        'id' => 'wamid.question',
                        'timestamp' => '1798502400',
                        'type' => 'text',
                        'text' => ['body' => $text],
                    ]],
                ],
            ]]]],
        ], JSON_THROW_ON_ERROR);

        return $this->call('POST', '/api/webhooks/whatsapp', server: [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_X_HUB_SIGNATURE_256' => 'sha256='.hash_hmac('sha256', $body, 'pilot-test-app-secret'),
        ], content: $body);
    }
}
