<?php

namespace Tests\Feature\Api\Webhooks;

use App\Actions\WhatsApp\ChatHistory;
use App\Actions\WhatsApp\GenerateWhatsAppReply;
use App\Models\Service;
use App\Models\WhatsAppConversation;
use App\Models\WhatsAppMessage;
use Carbon\CarbonInterface;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class WhatsAppChatHistoryTest extends TestCase
{
    use RefreshDatabase;

    private const CLAUDE_URL = 'https://api.anthropic.com/v1/messages';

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
        ]);

        Http::preventStrayRequests();
    }

    public function test_claude_reads_the_earlier_messages_of_the_chat(): void
    {
        Service::forceCreate([
            'name' => 'Primer corte', 'reference' => 'SRV-'.Str::upper(Str::random(8)), 'slug' => 'primer-corte',
            'price' => 35000, 'duration_min' => 60, 'active' => true,
        ]);
        $this->fake([$this->priceCall('primer corte'), $this->text('El servicio {{service}} cuesta {{price}}.'), $this->text('BOOK')]);

        $this->customer('¿Cuánto vale el primer corte?', 'wamid.first', 1798502400)->assertNoContent(200);
        $this->work();
        $this->travel(1)->minutes();
        $this->customer('Sí, quiero reservarlo', 'wamid.second', 1798502460)->assertNoContent(200);
        $this->work();

        Http::assertSent(fn (Request $request): bool => $request->url() === self::CLAUDE_URL
            && data_get($request->data(), 'messages') === [['role' => 'user', 'content' => "Mensajes anteriores del chat, solo como contexto:\n"
                ."Cliente: ¿Cuánto vale el primer corte?\nAsistente: El servicio Primer corte cuesta \$35.000 COP.\n\n"
                ."Último mensaje del cliente, el que respondes:\nSí, quiero reservarlo"]]);
    }

    public function test_messages_older_than_30_minutes_are_left_out(): void
    {
        $chat = $this->chat();
        $old = $this->message($chat, 'customer', '¿Cuánto vale el primer corte?', now()->subMinutes(31));
        $this->message($chat, 'bot', 'Primer corte cuesta $35.000 COP.', now()->subMinutes(31), replyTo: $old);
        $this->message($chat, 'customer', 'Hola', now()->subMinutes(5));
        $source = $this->message($chat, 'customer', 'Quiero reservar', now());

        $this->assertSame(['Cliente: Hola'], app(ChatHistory::class)->before($source));
    }

    public function test_only_the_last_six_messages_count(): void
    {
        $chat = $this->chat();
        foreach (range(1, 7) as $i) {
            $this->message($chat, $i % 2 === 1 ? 'customer' : 'bot', "Mensaje {$i}", now()->subMinutes(10 - $i));
        }
        $source = $this->message($chat, 'customer', 'Último', now());

        $this->assertSame([
            'Asistente: Mensaje 2', 'Cliente: Mensaje 3', 'Asistente: Mensaje 4',
            'Cliente: Mensaje 5', 'Asistente: Mensaje 6', 'Cliente: Mensaje 7',
        ], app(ChatHistory::class)->before($source));
    }

    public function test_unsent_replies_are_left_out_and_the_team_is_named(): void
    {
        $chat = $this->chat();
        $hello = $this->message($chat, 'customer', 'Hola', now()->subMinutes(3));
        $this->message($chat, 'bot', 'Respuesta descartada', now()->subMinutes(3), 'discarded', $hello);
        $this->message($chat, 'customer', '¿Hacen trenzas?', now()->subMinutes(2));
        $this->message($chat, 'staff', 'Sí, claro', now()->subMinute());
        $source = $this->message($chat, 'customer', '¿Y cuánto vale?', now());

        $this->assertSame(['Cliente: Hola', 'Cliente: ¿Hacen trenzas?', 'Equipo: Sí, claro'], app(ChatHistory::class)->before($source));
    }

    public function test_without_earlier_messages_claude_gets_only_the_last_one(): void
    {
        $this->fake([$this->text('GREETING')]);

        app(GenerateWhatsAppReply::class)->handle('Hola');

        Http::assertSent(fn (Request $request): bool => $request->url() === self::CLAUDE_URL
            && data_get($request->data(), 'messages') === [['role' => 'user', 'content' => 'Hola']]);
    }

    private function fake(array $claude): void
    {
        $sequence = Http::sequence();
        foreach ($claude as $response) {
            $sequence->push($response);
        }

        Http::fake([
            self::CLAUDE_URL.'/count_tokens' => Http::response(['input_tokens' => 1000]),
            self::CLAUDE_URL => $sequence,
            self::META_URL => Http::sequence()
                ->push(['messages' => [['id' => 'wamid.reply-1']]])
                ->push(['messages' => [['id' => 'wamid.reply-2']]]),
        ]);
    }

    private function priceCall(string $query): array
    {
        return [
            'stop_reason' => 'tool_use',
            'content' => [['type' => 'tool_use', 'id' => 'toolu_price', 'name' => 'search_service_price', 'input' => ['query' => $query]]],
            'usage' => ['input_tokens' => 1000, 'output_tokens' => 40],
        ];
    }

    private function text(string $text): array
    {
        return [
            'stop_reason' => 'end_turn',
            'content' => [['type' => 'text', 'text' => $text]],
            'usage' => ['input_tokens' => 1000, 'output_tokens' => 20],
        ];
    }

    private function chat(): WhatsAppConversation
    {
        return WhatsAppConversation::forceCreate([
            'business_phone_number_id' => '100000000001',
            'customer_wa_id' => '573000000001',
            'mode' => 'automatic',
            'mode_version' => 1,
            'mode_changed_at' => now()->subHour(),
        ]);
    }

    private function message(
        WhatsAppConversation $chat,
        string $author,
        string $body,
        CarbonInterface $at,
        string $status = 'sent',
        ?WhatsAppMessage $replyTo = null,
    ): WhatsAppMessage {
        return WhatsAppMessage::forceCreate([
            'conversation_id' => $chat->id,
            'reply_to_message_id' => $replyTo?->id,
            'author_type' => $author,
            'body' => $body,
            'mode_version' => 1,
            'reply_status' => $author === 'bot' ? $status : null,
            'created_at' => $at,
            'updated_at' => $at,
        ]);
    }

    private function work(): void
    {
        $this->artisan('queue:work', ['connection' => 'whatsapp', '--once' => true, '--sleep' => 0])->assertSuccessful();
        $this->assertDatabaseCount('failed_jobs', 0);
    }

    private function customer(string $text, string $id, int $timestamp): TestResponse
    {
        $body = json_encode([
            'object' => 'whatsapp_business_account',
            'entry' => [['changes' => [[
                'field' => 'messages',
                'value' => [
                    'metadata' => ['phone_number_id' => '100000000001'],
                    'messages' => [[
                        'from' => '573000000001',
                        'id' => $id,
                        'timestamp' => (string) $timestamp,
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
