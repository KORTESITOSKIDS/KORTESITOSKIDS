<?php

namespace Tests\Feature\Api\Webhooks;

use App\Actions\WhatsApp\BotReplies;
use App\Models\Business;
use App\Models\Service;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Illuminate\Testing\TestResponse;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class WhatsAppServiceDetailsTest extends TestCase
{
    use RefreshDatabase;

    private const CLAUDE_URL = 'https://api.anthropic.com/v1/messages';

    private const META_URL = 'https://graph.facebook.com/v25.0/100000000001/messages';

    private const DESCRIPTION = 'Para bebés desde los 6 meses, con calma y un mechón de recuerdo.';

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
            'app.frontend_url' => 'https://kortesitoskids.test',
        ]);

        Service::forceCreate([
            'name' => 'Primer corte', 'reference' => 'SRV-'.Str::upper(Str::random(8)), 'slug' => 'primer-corte',
            'price' => 35000, 'duration_min' => 60, 'description' => self::DESCRIPTION, 'active' => true,
        ]);

        Http::preventStrayRequests();
    }

    public function test_claude_answers_a_service_question_with_its_description(): void
    {
        $this->fakeClaude([$this->toolCall('search_service_price', ['query' => 'primer corte']),
            $this->text('Lo hacemos desde los 6 meses 😊 Dura 1 hora y cuesta $35.000 COP.')]);

        $this->customer('¿Desde qué edad hacen el primer corte?')->assertNoContent(200);
        $this->work();

        Http::assertSent(fn (Request $request): bool => $request->url() === self::CLAUDE_URL
            && json_decode((string) data_get($request->data(), 'messages.2.content.0.content'), true) === [
                'name' => 'Primer corte', 'price' => 35000, 'currency' => 'COP',
                'price_text' => '$35.000 COP', 'duration' => '1 hora', 'description' => self::DESCRIPTION,
            ]);
        $this->assertSentBody('Lo hacemos desde los 6 meses 😊 Dura 1 hora y cuesta $35.000 COP.');
    }

    public function test_an_invented_figure_falls_back_to_the_catalog_text(): void
    {
        $this->fakeClaude([$this->toolCall('search_service_price', ['query' => 'primer corte']), $this->text('Lo hacemos desde los 3 meses 😊')]);

        $this->customer('¿Desde qué edad hacen el primer corte?')->assertNoContent(200);
        $this->work();

        $this->assertSentBody("Primer corte cuesta \$35.000 COP.\n".self::DESCRIPTION);
    }

    #[DataProvider('fixedAnswers')]
    public function test_questions_without_data_get_honest_fixed_answers(string $code, string $body): void
    {
        $this->fakeClaude([$this->text($code)]);

        $this->customer('¿Tienen descuentos o parqueadero?')->assertNoContent(200);
        $this->work();

        $this->assertSentBody($body);
    }

    public static function fixedAnswers(): array
    {
        return [
            'descuentos' => ['DISCOUNTS', BotReplies::DISCOUNTS],
            'sin dato' => ['NO_DATA', BotReplies::NO_DATA],
        ];
    }

    public function test_asking_about_appointments_sends_the_booking_button(): void
    {
        $this->fakeClaude([$this->text('BOOKING_INFO')]);

        $this->customer('¿Es con cita?')->assertNoContent(200);
        $this->work();

        Http::assertSent(fn (Request $request): bool => $request->url() === self::META_URL
            && data_get($request->data(), 'interactive.body.text') === BotReplies::BOOKING_INFO
            && data_get($request->data(), 'interactive.action.parameters') === [
                'display_text' => 'Reservar',
                'url' => 'https://kortesitoskids.test/book',
            ]);
    }

    public function test_contact_and_about_come_from_the_business_profile(): void
    {
        Business::current()->update([
            'phone' => '602 555 0101',
            'instagram_url' => 'https://instagram.com/kortesitoskids',
            'tiktok_url' => null,
            'facebook_url' => null,
            'description' => 'Somos una peluquería pensada para niños.',
        ]);
        $this->fakeClaude([[
            'stop_reason' => 'tool_use',
            'content' => [$this->block('toolu_contact', ['topic' => 'contact']), $this->block('toolu_about', ['topic' => 'about'])],
            'usage' => ['input_tokens' => 1000, 'output_tokens' => 40],
        ]]);

        $this->customer('¿Quiénes son y cómo los contacto?')->assertNoContent(200);
        $this->work();

        $this->assertSentBody("Puedes encontrarnos aquí:\n• Teléfono: 602 555 0101\n• Instagram: https://instagram.com/kortesitoskids"
            ."\n\nSomos una peluquería pensada para niños.");
    }

    private function fakeClaude(array $responses): void
    {
        $sequence = Http::sequence();
        foreach ($responses as $response) {
            $sequence->push($response);
        }

        Http::fake([
            self::CLAUDE_URL.'/count_tokens' => Http::response(['input_tokens' => 1000]),
            self::CLAUDE_URL => $sequence,
            self::META_URL => Http::response(['messages' => [['id' => 'wamid.reply']]]),
        ]);
    }

    private function toolCall(string $name, array $input): array
    {
        return [
            'stop_reason' => 'tool_use',
            'content' => [['type' => 'tool_use', 'id' => 'toolu_service', 'name' => $name, 'input' => $input]],
            'usage' => ['input_tokens' => 1000, 'output_tokens' => 40],
        ];
    }

    private function block(string $id, array $input): array
    {
        return ['type' => 'tool_use', 'id' => $id, 'name' => 'get_business_info', 'input' => $input];
    }

    private function text(string $text): array
    {
        return [
            'stop_reason' => 'end_turn',
            'content' => [['type' => 'text', 'text' => $text]],
            'usage' => ['input_tokens' => 1000, 'output_tokens' => 20],
        ];
    }

    private function assertSentBody(string $body): void
    {
        Http::assertSent(fn (Request $request): bool => $request->url() === self::META_URL
            && data_get($request->data(), 'text.body') === $body);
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
