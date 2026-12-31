<?php

namespace Tests\Feature\Api\Webhooks;

use App\Enums\WhatsAppConversationMode;
use App\Enums\WhatsAppMessageAuthor;
use App\Enums\WhatsAppReplyStatus;
use App\Models\WhatsAppConversation;
use App\Models\WhatsAppMessage;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Http;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class WhatsAppWebhookTest extends TestCase
{
    use RefreshDatabase;

    private const URL = '/api/webhooks/whatsapp';

    private const META_URL = 'https://graph.facebook.com/v25.0/100000000001/messages';

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'services.whatsapp.pilot_enabled' => true,
            'services.whatsapp.test_recipients' => ['573000000001'],
            'services.whatsapp.phone_number_id' => '100000000001',
            'services.whatsapp.access_token' => 'pilot-test-access-token',
            'services.whatsapp.verify_token' => 'pilot-test-verify-token',
            'services.whatsapp.app_secret' => 'pilot-test-app-secret',
            'services.whatsapp.graph_version' => 'v25.0',
        ]);

        Http::preventStrayRequests();
    }

    public function test_disabled_pilot_does_not_accept_webhook_requests(): void
    {
        config(['services.whatsapp.pilot_enabled' => false]);

        $this->get(self::URL)->assertNotFound();
        $this->postEvent($this->event())->assertNotFound();
        Http::assertNothingSent();
    }

    public function test_meta_can_verify_the_callback_with_the_configured_token(): void
    {
        $query = '?hub.mode=subscribe&hub.challenge=000123&hub.verify_token=';

        $this->get(self::URL.$query.'pilot-test-verify-token')
            ->assertOk()
            ->assertContent('000123');

        $this->get(self::URL.$query.'incorrect')->assertForbidden();
    }

    public function test_only_events_with_a_valid_signature_can_trigger_a_reply(): void
    {
        $this->postEvent($this->event(), 'wrong-app-secret')->assertForbidden();
        $this->postJson(self::URL, $this->event())->assertForbidden();

        Http::assertNothingSent();
    }

    public function test_pilot_sends_the_fixed_reply_once_for_a_retried_event(): void
    {
        Http::fake([self::META_URL => Http::response(['messages' => [['id' => 'wamid.outbound']]])]);
        $event = $this->event();

        $this->postEvent($event)->assertNoContent(200);
        $this->postEvent($event)->assertNoContent(200);

        Http::assertSentCount(1);
        $this->assertDatabaseHas('whatsapp_conversations', [
            'business_phone_number_id' => '100000000001',
            'customer_wa_id' => '573000000001',
            'mode' => WhatsAppConversationMode::Automatic->value,
        ]);

        $this->assertDatabaseCount('whatsapp_messages', 2);
        $question = WhatsAppMessage::query()->where('meta_message_id', 'wamid.pilot')->sole();
        $reply = WhatsAppMessage::query()->where('meta_message_id', 'wamid.outbound')->sole();
        $this->assertSame(WhatsAppMessageAuthor::Customer, $question->author_type);
        $this->assertSame('Hola', $question->body);
        $this->assertSame(1, $question->mode_version);
        $this->assertSame('2026-12-29T00:00:00+00:00', $question->meta_occurred_at->toIso8601String());
        $this->assertSame(WhatsAppMessageAuthor::Bot, $reply->author_type);
        $this->assertSame(WhatsAppReplyStatus::Sent, $reply->reply_status);
        $this->assertSame($question->id, $reply->reply_to_message_id);
        $this->assertSame($question->conversation_id, $reply->conversation_id);

        Http::assertSent(fn (Request $request): bool => $request->url() === self::META_URL
            && $request->method() === 'POST'
            && $request->hasHeader('Authorization', 'Bearer pilot-test-access-token')
            && $request->data() === [
                'messaging_product' => 'whatsapp',
                'to' => '573000000001',
                'type' => 'text',
                'text' => ['body' => '¡Hola! Soy el asistente de Kortesitos Kids.'],
            ]);
    }

    public function test_pilot_ignores_unapproved_numbers_non_text_messages_and_status_events(): void
    {
        $this->postEvent($this->event(sender: '573000000002'))->assertNoContent(200);
        $this->postEvent($this->event(phoneNumberId: '100000000002'))->assertNoContent(200);
        $this->postEvent($this->event(type: 'image'))->assertNoContent(200);

        $event = $this->event();
        unset($event['entry'][0]['changes'][0]['value']['messages']);
        $event['entry'][0]['changes'][0]['value']['statuses'] = [['status' => 'delivered']];

        $this->postEvent($event)->assertNoContent(200);

        Http::assertNothingSent();
        $this->assertDatabaseEmpty('whatsapp_conversations');
        $this->assertDatabaseEmpty('whatsapp_messages');
    }

    public function test_a_rate_limited_send_can_be_retried_without_creating_another_reply(): void
    {
        Http::fake([
            self::META_URL => Http::sequence()
                ->push(['error' => ['message' => 'Rate limited']], 429)
                ->push(['messages' => [['id' => 'wamid.outbound']]]),
        ]);

        $event = $this->event();

        $this->postEvent($event)->assertServiceUnavailable();
        $this->assertDatabaseHas('whatsapp_messages', [
            'author_type' => 'bot',
            'reply_status' => 'pending',
            'meta_message_id' => null,
        ]);
        $this->postEvent($event)->assertNoContent(200);
        $this->postEvent($event)->assertNoContent(200);

        Http::assertSentCount(2);
        $this->assertDatabaseCount('whatsapp_messages', 2);
    }

    public function test_an_unconfirmed_send_is_not_repeated_when_meta_retries_the_incoming_event(): void
    {
        Http::fake([self::META_URL => Http::failedConnection()]);

        $this->postEvent($this->event())->assertNoContent(200);
        $this->postEvent($this->event())->assertNoContent(200);

        Http::assertSentCount(1);
        $this->assertDatabaseHas('whatsapp_messages', [
            'author_type' => 'bot',
            'reply_status' => 'delivery_unknown',
            'meta_message_id' => null,
        ]);
    }

    public function test_a_definitive_rejection_is_recorded_without_retrying_the_send(): void
    {
        Http::fake([self::META_URL => Http::response(['error' => ['message' => 'Invalid recipient']], 400)]);

        $this->postEvent($this->event())->assertNoContent(200);
        $this->postEvent($this->event())->assertNoContent(200);

        Http::assertSentCount(1);
        $this->assertDatabaseHas('whatsapp_messages', ['author_type' => 'bot', 'reply_status' => 'failed']);
    }

    public function test_a_concurrent_retry_cannot_claim_a_reply_that_is_already_sending(): void
    {
        $transactionLevel = DB::transactionLevel();
        Http::fake([self::META_URL => function () use ($transactionLevel) {
            $this->assertSame($transactionLevel, DB::transactionLevel());
            $this->assertDatabaseHas('whatsapp_messages', ['author_type' => 'bot', 'reply_status' => 'sending']);
            $this->postEvent($this->event())->assertNoContent(200);

            return Http::response(['messages' => [['id' => 'wamid.outbound']]]);
        }]);

        $this->postEvent($this->event())->assertNoContent(200);

        Http::assertSentCount(1);
        $this->assertDatabaseHas('whatsapp_messages', ['author_type' => 'bot', 'reply_status' => 'sent']);
    }

    public function test_a_manual_chat_does_not_stop_another_customer_from_getting_replies(): void
    {
        Http::fake([self::META_URL => Http::response(['messages' => [['id' => 'wamid.outbound']]])]);
        $manual = WhatsAppConversation::create([
            'business_phone_number_id' => '100000000001',
            'customer_wa_id' => '573000000001',
        ]);
        $manual->forceFill(['mode' => WhatsAppConversationMode::Manual, 'mode_version' => 2])->save();

        $this->postEvent($this->event(bsuid: 'CO.100001'))->assertNoContent(200);
        Http::assertNothingSent();
        $this->assertSame('CO.100001', $manual->refresh()->customer_bsuid);
        $this->assertDatabaseHas('whatsapp_messages', ['conversation_id' => $manual->id, 'author_type' => 'customer']);

        config(['services.whatsapp.test_recipients' => ['573000000002']]);
        $this->postEvent($this->event(sender: '573000000002', messageId: 'wamid.other'))->assertNoContent(200);

        Http::assertSentCount(1);
        Http::assertSent(fn (Request $request): bool => $request->data()['to'] === '573000000002');
        $this->assertSame(2, $manual->refresh()->mode_version);

        config(['services.whatsapp.test_recipients' => ['573000000001']]);
        $manual->forceFill(['mode' => WhatsAppConversationMode::Automatic, 'mode_version' => 3])->save();
        $this->postEvent($this->event(bsuid: 'CO.100001'))->assertNoContent(200);
        Http::assertSentCount(1);
    }

    public function test_learning_the_whatsapp_id_preserves_a_manual_chat_found_by_bsuid(): void
    {
        $conversation = WhatsAppConversation::create([
            'business_phone_number_id' => '100000000001',
            'customer_bsuid' => 'CO.100001',
        ]);
        $conversation->forceFill(['mode' => WhatsAppConversationMode::Manual, 'mode_version' => 2])->save();

        $this->postEvent($this->event(bsuid: 'CO.100001'))->assertNoContent(200);
        $this->postEvent($this->event(messageId: 'wamid.without-bsuid'))->assertNoContent(200);

        Http::assertNothingSent();
        $this->assertDatabaseCount('whatsapp_conversations', 1);
        $this->assertSame('573000000001', $conversation->refresh()->customer_wa_id);
        $this->assertSame(WhatsAppConversationMode::Manual, $conversation->mode);
    }

    public function test_conflicting_identifiers_do_not_merge_chats_or_trigger_a_reply(): void
    {
        WhatsAppConversation::create([
            'business_phone_number_id' => '100000000001',
            'customer_wa_id' => '573000000001',
        ]);
        WhatsAppConversation::create([
            'business_phone_number_id' => '100000000001',
            'customer_bsuid' => 'CO.100001',
        ]);

        $this->postEvent($this->event(bsuid: 'CO.100001'))->assertNoContent(200);

        Http::assertNothingSent();
        $this->assertDatabaseCount('whatsapp_conversations', 2);
    }

    public function test_a_pending_reply_is_discarded_when_the_mode_changes_before_sending(): void
    {
        $conversation = WhatsAppConversation::create([
            'business_phone_number_id' => '100000000001',
            'customer_wa_id' => '573000000001',
        ]);

        Event::listen('eloquent.created: '.WhatsAppMessage::class, function (WhatsAppMessage $message) use ($conversation): void {
            if ($message->author_type === WhatsAppMessageAuthor::Bot) {
                WhatsAppConversation::query()->whereKey($conversation->id)->update([
                    'mode' => WhatsAppConversationMode::Manual->value,
                    'mode_version' => 2,
                ]);
            }
        });

        $this->postEvent($this->event())->assertNoContent(200);

        Http::assertNothingSent();
        $this->assertSame(WhatsAppConversationMode::Manual, $conversation->refresh()->mode);
        $this->assertDatabaseHas('whatsapp_messages', ['author_type' => 'bot', 'reply_status' => 'discarded']);
    }

    public function test_a_retry_after_reactivation_discards_the_old_reply_and_accepts_a_new_message(): void
    {
        Http::fake([
            self::META_URL => Http::sequence()
                ->push(['error' => ['message' => 'Rate limited']], 429)
                ->push(['messages' => [['id' => 'wamid.outbound']]]),
        ]);

        $this->postEvent($this->event())->assertServiceUnavailable();
        $conversation = WhatsAppConversation::query()->sole();
        $conversation->forceFill(['mode' => WhatsAppConversationMode::Manual, 'mode_version' => 2])->save();
        $conversation->forceFill(['mode' => WhatsAppConversationMode::Automatic, 'mode_version' => 3])->save();

        $this->postEvent($this->event())->assertNoContent(200);
        Http::assertSentCount(1);
        $this->assertDatabaseHas('whatsapp_messages', ['meta_message_id' => 'wamid.pilot', 'mode_version' => 1]);
        $this->assertDatabaseHas('whatsapp_messages', ['author_type' => 'bot', 'reply_status' => 'discarded']);
        $this->postEvent($this->event(messageId: 'wamid.new'))->assertNoContent(200);
        Http::assertSentCount(2);
    }

    public function test_an_interrupted_send_is_marked_unknown_after_a_later_retry(): void
    {
        $conversation = WhatsAppConversation::create([
            'business_phone_number_id' => '100000000001',
            'customer_wa_id' => '573000000001',
        ]);
        $message = WhatsAppMessage::create([
            'conversation_id' => $conversation->id,
            'meta_message_id' => 'wamid.pilot',
            'author_type' => WhatsAppMessageAuthor::Customer,
            'mode_version' => 1,
        ]);
        $reply = WhatsAppMessage::create([
            'conversation_id' => $conversation->id,
            'reply_to_message_id' => $message->id,
            'author_type' => WhatsAppMessageAuthor::Bot,
            'reply_status' => WhatsAppReplyStatus::Sending,
            'send_started_at' => now()->subMinutes(2),
        ]);

        $this->postEvent($this->event())->assertNoContent(200);

        Http::assertNothingSent();
        $this->assertSame(WhatsAppReplyStatus::DeliveryUnknown, $reply->refresh()->reply_status);
    }

    private function postEvent(array $event, string $secret = 'pilot-test-app-secret'): TestResponse
    {
        $body = json_encode($event, JSON_THROW_ON_ERROR);

        return $this->call('POST', self::URL, server: [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_X_HUB_SIGNATURE_256' => 'sha256='.hash_hmac('sha256', $body, $secret),
        ], content: $body);
    }

    private function event(
        string $sender = '573000000001',
        string $phoneNumberId = '100000000001',
        string $type = 'text',
        string $messageId = 'wamid.pilot',
        ?string $bsuid = null,
    ): array {
        return [
            'object' => 'whatsapp_business_account',
            'entry' => [[
                'changes' => [[
                    'field' => 'messages',
                    'value' => [
                        'metadata' => ['phone_number_id' => $phoneNumberId],
                        'messages' => [[
                            'id' => $messageId,
                            'from' => $sender,
                            'from_user_id' => $bsuid,
                            'type' => $type,
                            'timestamp' => '1798502400',
                            'text' => ['body' => 'Hola'],
                        ]],
                    ],
                ]],
            ]],
        ];
    }
}
