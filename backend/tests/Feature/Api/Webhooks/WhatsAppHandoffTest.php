<?php

namespace Tests\Feature\Api\Webhooks;

use App\Actions\WhatsApp\HandOffToStaff;
use App\Enums\WhatsAppConversationMode;
use App\Models\WhatsAppConversation;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class WhatsAppHandoffTest extends TestCase
{
    use RefreshDatabase;

    private const PHONE_NUMBER_ID = '100000000001';

    private const RECIPIENT = '573000000001';

    private const OTHER_RECIPIENT = '573000000002';

    private const RESUME_MESSAGE = 'El asistente continúa contigo.';

    private const CLAUDE_URL = 'https://api.anthropic.com/v1/messages';

    private const META_URL = 'https://graph.facebook.com/v25.0/'.self::PHONE_NUMBER_ID.'/messages';

    private const HELP = "Puedo ayudarte con los servicios, los precios, la ubicación, los horarios y las reservas de Kortesitos Kids. ¿Qué quieres consultar?\n"
        .'Si prefieres hablar con una persona, escribe «quiero hablar con alguien».';

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'services.whatsapp.pilot_enabled' => true,
            'services.whatsapp.test_recipients' => [self::RECIPIENT, self::OTHER_RECIPIENT],
            'services.whatsapp.phone_number_id' => self::PHONE_NUMBER_ID,
            'services.whatsapp.access_token' => 'pilot-test-access-token',
            'services.whatsapp.app_secret' => 'pilot-test-app-secret',
            'services.whatsapp.graph_version' => 'v25.0',
            'services.whatsapp.resume_message' => self::RESUME_MESSAGE,
            'services.anthropic.whatsapp_pilot_enabled' => true,
            'services.anthropic.key' => 'pilot-test-claude-key',
            'services.anthropic.model' => 'claude-haiku-5-5',
            'services.anthropic.monthly_budget_usd' => '5',
        ]);

        Http::preventStrayRequests();
    }

    public function test_a_common_phrase_hands_off_without_calling_claude_even_without_budget(): void
    {
        config(['services.anthropic.monthly_budget_usd' => '0']);
        $this->fakeMeta();

        $this->postChanges($this->customer('handoff', 1798502400, 'Hola, quiero hablar con una persona, por favor'))->assertNoContent(200);
        $this->work();
        $this->postChanges($this->customer('later', 1798502405, '¿Cuánto vale el corte?'))->assertNoContent(200);

        $this->assertTextSent(self::RECIPIENT, HandOffToStaff::MESSAGE);
        Http::assertSentCount(1);
        $this->assertDatabaseCount('jobs', 0);
        $this->assertDatabaseHas('whatsapp_messages', ['author_type' => 'bot', 'is_handoff' => true, 'reply_status' => 'sent']);
        $this->assertConversation(self::RECIPIENT, WhatsAppConversationMode::Manual, 2);
    }

    public function test_claude_recognizes_other_ways_to_ask_for_a_person(): void
    {
        $this->fakeClaudeAndMeta('HANDOFF');

        $this->postChanges($this->customer('owner', 1798502400, '¿Me comunica con la dueña?'))->assertNoContent(200);
        $this->work();

        $this->assertTextSent(self::RECIPIENT, HandOffToStaff::MESSAGE);
        $this->assertDatabaseHas('whatsapp_messages', ['author_type' => 'bot', 'is_handoff' => true, 'reply_status' => 'sent']);
        $this->assertConversation(self::RECIPIENT, WhatsAppConversationMode::Manual, 2);
    }

    public function test_a_handoff_discards_the_pending_reply_and_other_chats_keep_the_bot(): void
    {
        $this->fakeClaudeAndMeta('GENERAL_HELP');

        $this->postChanges($this->customer('question', 1798502400))->assertNoContent(200);
        $this->postChanges($this->customer('handoff', 1798502401, 'Quiero hablar con alguien'))->assertNoContent(200);
        $this->postChanges($this->customer('other', 1798502402, from: self::OTHER_RECIPIENT))->assertNoContent(200);
        $this->work(3);

        $this->assertTextSent(self::RECIPIENT, HandOffToStaff::MESSAGE);
        $this->assertTextSent(self::OTHER_RECIPIENT, self::HELP);
        Http::assertNotSent(fn (Request $request): bool => $request->url() === self::META_URL
            && data_get($request->data(), 'to') === self::RECIPIENT
            && data_get($request->data(), 'text.body') === self::HELP);
        $this->assertDatabaseHas('whatsapp_messages', ['author_type' => 'bot', 'reply_status' => 'discarded', 'is_handoff' => false]);
        $this->assertConversation(self::OTHER_RECIPIENT, WhatsAppConversationMode::Automatic, 1);
    }

    public function test_a_failed_notice_is_sent_when_meta_retries_the_message(): void
    {
        config(['services.anthropic.whatsapp_pilot_enabled' => false]);
        Http::fake([self::META_URL => Http::sequence()
            ->push([], 429)
            ->push(['messages' => [['id' => 'wamid.notice']]])]);
        $handoff = $this->customer('handoff', 1798502400, 'Necesito hablar con un asesor');

        $this->postChanges($handoff)->assertStatus(503);
        $this->postChanges($handoff)->assertNoContent(200);

        Http::assertSentCount(2);
        $this->assertTextSent(self::RECIPIENT, HandOffToStaff::MESSAGE);
        $this->assertDatabaseHas('whatsapp_messages', ['is_handoff' => true, 'reply_status' => 'sent', 'meta_message_id' => 'wamid.notice']);
        $this->assertConversation(self::RECIPIENT, WhatsAppConversationMode::Manual, 2);
    }

    public function test_asking_again_while_the_team_attends_does_not_repeat_the_notice(): void
    {
        config(['services.anthropic.whatsapp_pilot_enabled' => false]);
        $this->fakeMeta();

        $this->postChanges($this->customer('first', 1798502400, 'Quiero hablar con alguien'))->assertNoContent(200);
        $this->postChanges($this->customer('second', 1798502401, '¿Hola? Quiero hablar con alguien'))->assertNoContent(200);

        Http::assertSentCount(1);
        $this->assertConversation(self::RECIPIENT, WhatsAppConversationMode::Manual, 2);
    }

    public function test_similar_words_do_not_hand_off(): void
    {
        $this->assertTrue(HandOffToStaff::requested('QUIERO HABLAR CON UNA PERSONA'));
        $this->assertTrue(HandOffToStaff::requested('Me gustaría comunicarme con   una asesora'));
        $this->assertTrue(HandOffToStaff::requested('Atención humana, por favor'));
        $this->assertFalse(HandOffToStaff::requested('¿Hablaron con alguien del salón?'));
        $this->assertFalse(HandOffToStaff::requested('¿Tienen asesoría de imagen?'));

        config(['services.anthropic.whatsapp_pilot_enabled' => false]);
        $this->fakeMeta();

        $this->postChanges($this->customer('advice', 1798502400, '¿Tienen asesoría de imagen?'))->assertNoContent(200);

        $this->assertTextSent(self::RECIPIENT, '¡Hola! Soy el asistente de Kortesitos Kids.');
        $this->assertDatabaseMissing('whatsapp_messages', ['is_handoff' => true]);
        $this->assertConversation(self::RECIPIENT, WhatsAppConversationMode::Automatic, 1);
    }

    public function test_the_staff_resume_message_gives_the_chat_back_to_the_bot(): void
    {
        config(['services.anthropic.whatsapp_pilot_enabled' => false]);
        $this->fakeMeta();

        $this->postChanges($this->customer('handoff', 1798502400, 'Quiero hablar con alguien'))->assertNoContent(200);
        $this->postChanges($this->staff('resume', 1798502410, self::RESUME_MESSAGE))->assertNoContent(200);
        $this->postChanges($this->customer('back', 1798502420))->assertNoContent(200);

        Http::assertSentCount(2);
        $this->assertTextSent(self::RECIPIENT, '¡Hola! Soy el asistente de Kortesitos Kids.');
        $this->assertConversation(self::RECIPIENT, WhatsAppConversationMode::Automatic, 3);
    }

    public function test_the_resume_command_only_gives_test_chats_back_to_the_bot(): void
    {
        config(['services.anthropic.whatsapp_pilot_enabled' => false]);
        $this->fakeMeta();

        $this->artisan('whatsapp:resume', ['number' => '573000000009'])->assertFailed();
        $this->artisan('whatsapp:resume', ['number' => self::RECIPIENT])->assertFailed();

        $this->postChanges($this->customer('handoff', 1798502400, 'Quiero hablar con alguien'))->assertNoContent(200);
        $this->artisan('whatsapp:resume', ['number' => '+57 300 000 0001'])->assertSuccessful();
        $this->assertConversation(self::RECIPIENT, WhatsAppConversationMode::Automatic, 3);

        $this->artisan('whatsapp:resume', ['number' => self::RECIPIENT])->assertSuccessful();
        $this->assertConversation(self::RECIPIENT, WhatsAppConversationMode::Automatic, 3);

        $this->postChanges($this->customer('back', 1798502401))->assertNoContent(200);
        Http::assertSentCount(2);
    }

    private function assertConversation(string $recipient, WhatsAppConversationMode $mode, int $version): void
    {
        $conversation = WhatsAppConversation::query()->where('customer_wa_id', $recipient)->sole();

        $this->assertSame($mode, $conversation->mode);
        $this->assertSame($version, $conversation->mode_version);
    }

    private function assertTextSent(string $recipient, string $text): void
    {
        Http::assertSent(fn (Request $request): bool => $request->url() === self::META_URL
            && data_get($request->data(), 'to') === $recipient
            && data_get($request->data(), 'type') === 'text'
            && data_get($request->data(), 'text.body') === $text);
    }

    private function fakeMeta(): void
    {
        Http::fake([self::META_URL => Http::sequence()
            ->push(['messages' => [['id' => 'wamid.reply-1']]])
            ->push(['messages' => [['id' => 'wamid.reply-2']]])]);
    }

    private function fakeClaudeAndMeta(string $codeWord): void
    {
        Http::fake([
            self::CLAUDE_URL.'/count_tokens' => Http::response(['input_tokens' => 1000]),
            self::CLAUDE_URL => Http::response([
                'stop_reason' => 'end_turn',
                'content' => [['type' => 'text', 'text' => $codeWord]],
                'usage' => ['input_tokens' => 1000, 'output_tokens' => 5],
            ]),
            self::META_URL => Http::sequence()
                ->push(['messages' => [['id' => 'wamid.reply-1']]])
                ->push(['messages' => [['id' => 'wamid.reply-2']]]),
        ]);
    }

    private function work(int $jobs = 1): void
    {
        for ($i = 0; $i < $jobs; $i++) {
            $this->artisan('queue:work', ['connection' => 'whatsapp', '--once' => true, '--sleep' => 0])->assertSuccessful();
        }

        $this->assertDatabaseCount('failed_jobs', 0);
    }

    private function postChanges(array ...$changes): TestResponse
    {
        $body = json_encode([
            'object' => 'whatsapp_business_account',
            'entry' => [['changes' => $changes]],
        ], JSON_THROW_ON_ERROR);

        return $this->call('POST', '/api/webhooks/whatsapp', server: [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_X_HUB_SIGNATURE_256' => 'sha256='.hash_hmac('sha256', $body, 'pilot-test-app-secret'),
        ], content: $body);
    }

    private function customer(string $id, int $timestamp, string $body = 'Hola', string $from = self::RECIPIENT): array
    {
        return [
            'field' => 'messages',
            'value' => [
                'metadata' => ['phone_number_id' => self::PHONE_NUMBER_ID],
                'messages' => [[
                    'from' => $from,
                    'id' => $id,
                    'timestamp' => (string) $timestamp,
                    'type' => 'text',
                    'text' => ['body' => $body],
                ]],
            ],
        ];
    }

    private function staff(string $id, int $timestamp, string $body): array
    {
        return [
            'field' => 'smb_message_echoes',
            'value' => [
                'metadata' => ['phone_number_id' => self::PHONE_NUMBER_ID],
                'message_echoes' => [[
                    'from' => '15550000001',
                    'to' => self::RECIPIENT,
                    'id' => $id,
                    'timestamp' => (string) $timestamp,
                    'type' => 'text',
                    'text' => ['body' => $body],
                ]],
            ],
        ];
    }
}
