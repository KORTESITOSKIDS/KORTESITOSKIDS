<?php

namespace Tests\Feature\Api\Webhooks;

use App\Actions\WhatsApp\RunBotTool;
use App\Models\Business;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Testing\TestResponse;
use Mockery\MockInterface;
use Tests\TestCase;

class WhatsAppLocationButtonTest extends TestCase
{
    use RefreshDatabase;

    private const CLAUDE_URL = 'https://api.anthropic.com/v1/messages';

    private const COUNT_URL = self::CLAUDE_URL.'/count_tokens';

    private const META_URL = 'https://graph.facebook.com/v25.0/100000000001/messages';

    private const MAPS_URL = 'https://www.google.com/maps/dir/?api=1&destination=3.4%2C-76.5';

    protected function setUp(): void
    {
        parent::setUp();

        config([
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
        Http::preventStrayRequests();
    }

    public function test_a_location_question_sends_the_address_with_a_directions_button(): void
    {
        $this->fakeClaudeAndMeta(Http::response(['messages' => [['id' => 'wamid.location']]]));

        $this->customer()->assertNoContent(200);
        $this->work();

        $this->assertButtonSent('Estamos en Dirección de prueba.');
        $this->assertDatabaseHas('whatsapp_messages', [
            'author_type' => 'bot',
            'body' => 'Estamos en Dirección de prueba.',
            'button_url' => self::MAPS_URL,
            'button_label' => 'Cómo llegar',
            'reply_status' => 'sent',
        ]);
    }

    public function test_a_retried_send_keeps_the_directions_button(): void
    {
        $this->fakeClaudeAndMeta(Http::sequence()->push([], 429)->push(['messages' => [['id' => 'wamid.location']]]));

        $this->customer()->assertNoContent(200);
        $this->work();
        $this->travel(16)->seconds();
        $this->work();

        $sends = Http::recorded(fn (Request $request): bool => $request->url() === self::META_URL);
        $this->assertCount(2, $sends);
        foreach ($sends as [$request]) {
            $this->assertSame(self::MAPS_URL, data_get($request->data(), 'interactive.action.parameters.url'));
        }
        $this->assertDatabaseHas('whatsapp_messages', ['author_type' => 'bot', 'reply_status' => 'sent']);
    }

    public function test_an_answer_too_long_for_a_button_keeps_the_directions_link_as_text(): void
    {
        $address = str_repeat('Dirección larga ', 70);
        $this->mock(RunBotTool::class, fn (MockInterface $mock) => $mock
            ->shouldReceive('definitions')->andReturn([])
            ->shouldReceive('handle')->andReturn(['address' => $address, 'maps_url' => self::MAPS_URL]));
        $this->fakeClaudeAndMeta(Http::response(['messages' => [['id' => 'wamid.location']]]));

        $this->customer()->assertNoContent(200);
        $this->work();

        $text = "Estamos en {$address}.\nCómo llegar: ".self::MAPS_URL;
        Http::assertSent(fn (Request $request): bool => $request->url() === self::META_URL
            && data_get($request->data(), 'type') === 'text'
            && data_get($request->data(), 'text.body') === $text);
        $this->assertDatabaseHas('whatsapp_messages', ['author_type' => 'bot', 'button_url' => null, 'button_label' => null, 'reply_status' => 'sent']);
    }

    private function fakeClaudeAndMeta(mixed $metaResponse): void
    {
        Http::fake([
            self::COUNT_URL => Http::response(['input_tokens' => 1000]),
            self::CLAUDE_URL => Http::response([
                'stop_reason' => 'tool_use',
                'content' => [[
                    'type' => 'tool_use',
                    'id' => 'toolu_business',
                    'name' => 'get_business_info',
                    'input' => ['topic' => 'location'],
                ]],
                'usage' => ['input_tokens' => 1000, 'output_tokens' => 40],
            ]),
            self::META_URL => $metaResponse,
        ]);
    }

    private function assertButtonSent(string $text): void
    {
        Http::assertSent(fn (Request $request): bool => $request->url() === self::META_URL
            && data_get($request->data(), 'type') === 'interactive'
            && data_get($request->data(), 'interactive.type') === 'cta_url'
            && data_get($request->data(), 'interactive.body.text') === $text
            && data_get($request->data(), 'interactive.action') === [
                'name' => 'cta_url',
                'parameters' => ['display_text' => 'Cómo llegar', 'url' => self::MAPS_URL],
            ]);
    }

    private function work(): void
    {
        $this->artisan('queue:work', ['connection' => 'whatsapp', '--once' => true, '--sleep' => 0])->assertSuccessful();
        $this->assertDatabaseCount('failed_jobs', 0);
    }

    private function customer(): TestResponse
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
                        'text' => ['body' => 'Envíame la ubicación, porfa'],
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
