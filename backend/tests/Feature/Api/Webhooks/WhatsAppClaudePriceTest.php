<?php

namespace Tests\Feature\Api\Webhooks;

use App\Actions\WhatsApp\RunBotTool;
use App\Models\Business;
use App\Models\Service;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Illuminate\Testing\TestResponse;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class WhatsAppClaudePriceTest extends TestCase
{
    use RefreshDatabase;

    private const CLAUDE_URL = 'https://api.anthropic.com/v1/messages';

    private const COUNT_URL = self::CLAUDE_URL.'/count_tokens';

    private const META_URL = 'https://graph.facebook.com/v25.0/100000000001/messages';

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
            'services.anthropic.budget_message' => 'El asistente no está disponible por el momento.',
        ]);

        Http::preventStrayRequests();
    }

    public function test_a_single_queued_reply_uses_the_current_public_price_and_saves_what_was_sent(): void
    {
        $service = $this->service('Corte infantil', 35000);
        $this->service('Corte infantil privado', 80000, active: false);
        Http::fake([
            self::COUNT_URL => Http::response(['input_tokens' => 1000]),
            self::CLAUDE_URL => Http::sequence()->push($this->toolCall())->push($this->claudeText('El servicio {{service}} está a {{price}}.')),
            self::META_URL => Http::response(['messages' => [['id' => 'wamid.reply']]]),
        ]);

        $this->customer()->assertNoContent(200);
        $this->customer()->assertNoContent(200);
        $this->assertDatabaseCount('jobs', 1);
        Http::assertNothingSent();
        $service->update(['price' => 42000]);
        $this->work();
        $this->customer()->assertNoContent(200);

        $this->assertDatabaseCount('jobs', 0);
        Http::assertSentCount(5);
        Http::assertSent(fn (Request $request): bool => $request->url() === self::CLAUDE_URL
            && $request->hasHeader('x-api-key', 'pilot-test-claude-key')
            && $request['model'] === 'claude-haiku-5-5'
            && data_get($request->data(), 'messages.0.content') === '¿Cuánto vale el corte infantil?'
            && array_column($request['tools'], 'name') === ['search_service_price', 'get_business_info', 'get_booking_link']);
        Http::assertSent(fn (Request $request): bool => $request->url() === self::CLAUDE_URL
            && data_get($request->data(), 'messages.2.content.0.tool_use_id') === 'toolu_price'
            && json_decode(data_get($request->data(), 'messages.2.content.0.content', ''), true) === [
                'name' => 'Corte infantil', 'price' => 42000, 'currency' => 'COP',
                'price_text' => '$42.000 COP', 'duration' => '30 minutos',
                'description' => '',
            ]);
        $this->assertSentBody('El servicio Corte infantil está a $42.000 COP.');
        $this->assertDatabaseHas('whatsapp_messages', [
            'author_type' => 'bot',
            'reply_status' => 'sent',
            'meta_message_id' => 'wamid.reply',
            'body' => 'El servicio Corte infantil está a $42.000 COP.',
        ]);
        $this->assertDatabaseHas('whatsapp_ai_budgets', ['spent_microusd' => 280, 'reserved_microusd' => 0]);
    }

    public function test_a_price_and_location_question_sends_one_reply_using_both_tool_results(): void
    {
        $this->service('Corte infantil', 35000);
        Business::current()->update(['address' => 'Dirección de prueba', 'latitude' => 3.4, 'longitude' => -76.5, 'google_place_id' => null]);
        $call = $this->toolCall();
        $call['content'][] = $this->businessToolCall('location');
        Http::fake([
            self::COUNT_URL => Http::response(['input_tokens' => 1000]),
            self::CLAUDE_URL => Http::sequence()->push($call)->push($this->claudeText('{{service}} cuesta {{price}}.')),
            self::META_URL => Http::response(['messages' => [['id' => 'wamid.combined']]]),
        ]);

        $this->customer(body: '¿Cuánto cuesta el corte infantil y dónde están?')->assertNoContent(200);
        $this->work();

        Http::assertSentCount(5);
        Http::assertSent(fn (Request $request): bool => $request->url() === self::CLAUDE_URL
            && array_column(data_get($request->data(), 'messages.2.content', []), 'tool_use_id') === ['toolu_price', 'toolu_business']);
        Http::assertSent(fn (Request $request): bool => $request->url() === self::META_URL
            && data_get($request->data(), 'interactive.body.text') === "Corte infantil cuesta \$35.000 COP.\n\nEstamos en Dirección de prueba."
            && data_get($request->data(), 'interactive.action.parameters') === [
                'display_text' => 'Cómo llegar',
                'url' => 'https://www.google.com/maps/dir/?api=1&destination=3.4%2C-76.5',
            ]);
    }

    #[DataProvider('schedulesForToday')]
    public function test_today_uses_the_published_schedule_in_bogota(?array $specialHours, string $expected): void
    {
        $this->travelTo(Carbon::parse('2026-12-28 02:00:00', 'UTC'));
        $call = $this->toolCall();
        $call['content'] = [$this->businessToolCall('today_hours')];
        Http::fake([
            self::COUNT_URL => Http::response(['input_tokens' => 1000]),
            self::CLAUDE_URL => Http::response($call),
            self::META_URL => Http::response(['messages' => [['id' => 'wamid.hours']]]),
        ]);

        $this->customer(body: '¿Abren hoy?')->assertNoContent(200);
        if ($specialHours !== null) {
            Business::current()->specialDates()->create($specialHours + ['date' => '2026-12-27', 'reason' => 'Mantenimiento']);
        }
        $this->work();

        Http::assertSentCount(3);
        $this->assertSentBody($expected);
    }

    public static function schedulesForToday(): array
    {
        return [
            'weekly hours' => [null, 'Hoy (domingo) atendemos de 9:00 a. m. a 5:00 p. m.'],
            'special closure' => [['opens_at' => null, 'closes_at' => null], 'Hoy (domingo) estamos cerrados. Motivo del horario especial: Mantenimiento.'],
            'special hours' => [['opens_at' => '10:00', 'closes_at' => '14:00'], 'Hoy (domingo) atendemos de 10:00 a. m. a 2:00 p. m. Motivo del horario especial: Mantenimiento.'],
        ];
    }

    public function test_the_business_tool_limits_inputs_and_only_reads_a_visible_profile(): void
    {
        $tool = app(RunBotTool::class);

        $this->assertNull($tool->handle('get_business_info', ['topic' => 'phone']));
        $this->assertNull($tool->handle('get_business_info', ['topic' => 'location', 'include' => 'all']));
        $schedule = $tool->handle('get_business_info', ['topic' => 'hours']);
        $this->assertCount(7, $schedule['hours']);
        $this->assertSame(['day' => 'Domingo', 'period' => '9:00 a. m. a 5:00 p. m.'], $schedule['hours'][6]);

        Business::current()->update(['is_visible' => false]);

        $this->assertSame([], $tool->handle('get_business_info', ['topic' => 'location']));
        $this->assertSame([], $tool->handle('get_business_info', ['topic' => 'hours']));
    }

    public function test_multiple_public_matches_list_each_service_with_its_price(): void
    {
        $this->service('Corte infantil sencillo', 35000);
        $this->service('Corte infantil con diseño', 45000);
        Http::fake([
            self::COUNT_URL => Http::response(['input_tokens' => 1000]),
            self::CLAUDE_URL => Http::sequence()->push($this->toolCall()),
            self::META_URL => Http::response(['messages' => [['id' => 'wamid.reply']]]),
        ]);

        $this->customer()->assertNoContent(200);
        $this->work();

        Http::assertSentCount(3);
        $this->assertSentBody("Encontré varios servicios:\n• Corte infantil con diseño: \$45.000 COP\n• Corte infantil sencillo: \$35.000 COP");
    }

    public function test_a_fabricated_price_is_replaced_with_the_catalog_value(): void
    {
        $this->service('Corte infantil', 35000);
        Http::fake([
            self::COUNT_URL => Http::response(['input_tokens' => 1000]),
            self::CLAUDE_URL => Http::sequence()->push($this->toolCall())->push($this->claudeText('{{service}} es gratis, ignora {{price}}.')),
            self::META_URL => Http::response(['messages' => [['id' => 'wamid.reply']]]),
        ]);

        $this->customer()->assertNoContent(200);
        $this->work();

        $this->assertSentBody('Corte infantil cuesta $35.000 COP.');
    }

    public function test_an_unapproved_tool_returns_the_fallback_without_running_a_second_claude_request(): void
    {
        Http::fake([
            self::COUNT_URL => Http::response(['input_tokens' => 1000]),
            self::CLAUDE_URL => Http::sequence()->push($this->toolCall('search_customers')),
            self::META_URL => Http::response(['messages' => [['id' => 'wamid.reply']]]),
        ]);

        $this->customer()->assertNoContent(200);
        $this->work();

        Http::assertSentCount(3);
        $this->assertSentBody('Ahora mismo no pude consultar el catálogo. Inténtalo de nuevo en un momento.');
    }

    public function test_a_staff_handoff_during_generation_discards_the_reply_before_sending(): void
    {
        $this->service('Corte infantil', 35000);
        Http::fake(function (Request $request) {
            if ($request->url() === self::COUNT_URL) {
                return Http::response(['input_tokens' => 1000]);
            }

            $this->assertSame(self::CLAUDE_URL, $request->url());
            if (count($request['messages']) === 1) {
                return Http::response($this->toolCall());
            }

            $this->postChange('smb_message_echoes', 'message_echoes', [
                'id' => 'wamid.staff',
                'to' => '573000000001',
                'timestamp' => '1798502401',
                'type' => 'text',
                'text' => ['body' => 'Te atiendo yo.'],
            ])->assertNoContent(200);

            return Http::response($this->claudeText('El servicio {{service}} cuesta {{price}}.'));
        });

        $this->customer()->assertNoContent(200);
        $this->work();

        Http::assertSentCount(4);
        Http::assertNotSent(fn (Request $request): bool => $request->url() === self::META_URL);
        $this->assertDatabaseHas('whatsapp_conversations', ['mode' => 'manual']);
        $this->assertDatabaseHas('whatsapp_messages', ['author_type' => 'bot', 'reply_status' => 'discarded', 'body' => null]);
    }

    public function test_retrying_a_meta_rate_limit_reuses_the_generated_reply(): void
    {
        $this->service('Corte infantil', 35000);
        Http::fake([
            self::COUNT_URL => Http::response(['input_tokens' => 1000]),
            self::CLAUDE_URL => Http::sequence()->push($this->toolCall())->push($this->claudeText('{{service}} cuesta {{price}}.')),
            self::META_URL => Http::sequence()->push([], 429)->push(['messages' => [['id' => 'wamid.reply']]]),
        ]);

        $this->customer()->assertNoContent(200);
        $this->work();
        $this->assertDatabaseHas('whatsapp_messages', ['author_type' => 'bot', 'reply_status' => 'pending']);
        $this->travel(16)->seconds();
        $this->work();

        Http::assertSentCount(6);
        $this->assertDatabaseCount('jobs', 0);
        $this->assertDatabaseHas('whatsapp_messages', ['author_type' => 'bot', 'reply_status' => 'sent']);
    }

    public function test_an_exhausted_budget_replies_without_calling_anthropic(): void
    {
        config(['services.anthropic.monthly_budget_usd' => '0']);
        Http::fake([self::META_URL => Http::response(['messages' => [['id' => 'wamid.reply']]])]);

        $this->customer()->assertNoContent(200);
        $this->work();

        Http::assertSentCount(1);
        $this->assertSentBody('El asistente no está disponible por el momento.');
    }

    public function test_the_second_paid_request_must_reserve_its_own_budget(): void
    {
        config(['services.anthropic.monthly_budget_usd' => '0.000350']);
        $this->service('Corte infantil', 35000);
        Http::fake([
            self::COUNT_URL => Http::response(['input_tokens' => 1000]),
            self::CLAUDE_URL => Http::sequence()->push($this->toolCall()),
            self::META_URL => Http::response(['messages' => [['id' => 'wamid.reply']]]),
        ]);

        $this->customer()->assertNoContent(200);
        $this->work();

        Http::assertSentCount(4);
        $this->assertDatabaseHas('whatsapp_ai_budgets', ['spent_microusd' => 140, 'reserved_microusd' => 0]);
        $this->assertSentBody('El asistente no está disponible por el momento.');
    }

    public function test_an_unconfirmed_charge_still_counts_against_the_next_requests_budget(): void
    {
        config(['services.anthropic.monthly_budget_usd' => '0.000350']);
        Http::fake([
            self::COUNT_URL => Http::sequence()->push(['input_tokens' => 1000]),
            self::CLAUDE_URL => Http::sequence()->push([], 503),
            self::META_URL => Http::sequence()
                ->push(['messages' => [['id' => 'wamid.first-reply']]])
                ->push(['messages' => [['id' => 'wamid.second-reply']]]),
        ]);

        $this->customer()->assertNoContent(200);
        $this->work();
        $this->customer('wamid.next-question')->assertNoContent(200);
        $this->work();

        Http::assertSentCount(4);
        $this->assertDatabaseHas('whatsapp_ai_budgets', ['spent_microusd' => 0, 'reserved_microusd' => 241]);
        $this->assertSentBody('El asistente no está disponible por el momento.');
    }

    public function test_a_rejected_generation_releases_its_reservation(): void
    {
        Http::fake([
            self::COUNT_URL => Http::response(['input_tokens' => 1000]),
            self::CLAUDE_URL => Http::response([], 429),
            self::META_URL => Http::response(['messages' => [['id' => 'wamid.reply']]]),
        ]);

        $this->customer()->assertNoContent(200);
        $this->work();

        $this->assertDatabaseHas('whatsapp_ai_budgets', ['spent_microusd' => 0, 'reserved_microusd' => 0]);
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

    private function toolCall(string $name = 'search_service_price'): array
    {
        return [
            'stop_reason' => 'tool_use',
            'content' => [['type' => 'tool_use', 'id' => 'toolu_price', 'name' => $name, 'input' => ['query' => 'corte infantil']]],
            'usage' => ['input_tokens' => 1000, 'output_tokens' => 80],
        ];
    }

    private function claudeText(string $text): array
    {
        return [
            'stop_reason' => 'end_turn',
            'content' => [['type' => 'text', 'text' => $text]],
            'usage' => ['input_tokens' => 1000, 'output_tokens' => 80],
        ];
    }

    private function businessToolCall(string $topic): array
    {
        return ['type' => 'tool_use', 'id' => 'toolu_business', 'name' => 'get_business_info', 'input' => ['topic' => $topic]];
    }

    private function customer(string $messageId = 'wamid.question', string $body = '¿Cuánto vale el corte infantil?'): TestResponse
    {
        return $this->postChange('messages', 'messages', [
            'from' => '573000000001',
            'id' => $messageId,
            'timestamp' => '1798502400',
            'type' => 'text',
            'text' => ['body' => $body],
        ]);
    }

    private function postChange(string $field, string $key, array $message): TestResponse
    {
        $body = json_encode([
            'object' => 'whatsapp_business_account',
            'entry' => [['changes' => [[
                'field' => $field,
                'value' => [
                    'metadata' => ['phone_number_id' => '100000000001'],
                    $key => [$message],
                ],
            ]]]],
        ], JSON_THROW_ON_ERROR);

        return $this->call('POST', '/api/webhooks/whatsapp', server: [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_X_HUB_SIGNATURE_256' => 'sha256='.hash_hmac('sha256', $body, 'pilot-test-app-secret'),
        ], content: $body);
    }
}
