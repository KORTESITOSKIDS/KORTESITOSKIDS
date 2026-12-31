<?php

namespace Tests\Feature\Api\Webhooks;

use App\Enums\WhatsAppConversationMode;
use App\Models\WhatsAppConversation;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class WhatsAppStaffWebhookTest extends TestCase
{
    use RefreshDatabase;

    private const URL = '/api/webhooks/whatsapp';

    private const PHONE_NUMBER_ID = '100000000001';

    private const RECIPIENT = '573000000001';

    private const BSUID = 'CO.123456789';

    private const RESUME_MESSAGE = 'El asistente continúa contigo.';

    private const META_URL = 'https://graph.facebook.com/v25.0/'.self::PHONE_NUMBER_ID.'/messages';

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'services.whatsapp.pilot_enabled' => true,
            'services.whatsapp.test_recipients' => [self::RECIPIENT],
            'services.whatsapp.phone_number_id' => self::PHONE_NUMBER_ID,
            'services.whatsapp.access_token' => 'pilot-test-access-token',
            'services.whatsapp.app_secret' => 'pilot-test-app-secret',
            'services.whatsapp.graph_version' => 'v25.0',
            'services.whatsapp.resume_message' => self::RESUME_MESSAGE,
        ]);

        Http::preventStrayRequests();
    }

    public function test_a_signed_staff_message_pauses_its_chat_and_discards_pending_replies(): void
    {
        Http::fake([self::META_URL => Http::response([], 429)]);
        $anotherConversation = WhatsAppConversation::create([
            'business_phone_number_id' => self::PHONE_NUMBER_ID,
            'customer_wa_id' => '573000000002',
        ]);

        $this->postChanges($this->customer('queued', 1798502400))->assertStatus(503);
        $this->postChanges($this->staff('takeover', 1798502401))->assertNoContent(200);
        $this->postChanges($this->customer('queued', 1798502400))->assertNoContent(200);
        $this->postChanges($this->customer('paused', 1798502402, self::RESUME_MESSAGE))->assertNoContent(200);

        $this->assertDatabaseHas('whatsapp_conversations', [
            'customer_wa_id' => self::RECIPIENT,
            'mode' => 'manual',
            'mode_version' => 2,
        ]);
        $this->assertSame(WhatsAppConversationMode::Automatic, $anotherConversation->refresh()->mode);
        $this->assertDatabaseHas('whatsapp_messages', [
            'meta_message_id' => 'takeover',
            'author_type' => 'staff',
            'body' => 'Te atiendo yo.',
            'meta_occurred_at' => '2026-12-29 00:00:01',
        ]);
        $this->assertDatabaseHas('whatsapp_messages', ['author_type' => 'bot', 'reply_status' => 'discarded']);
        $this->assertDatabaseHas('whatsapp_messages', ['meta_message_id' => 'paused', 'author_type' => 'customer']);
        Http::assertSentCount(1);
    }

    public function test_only_staff_can_resume_and_delayed_or_retried_messages_do_not_reopen_a_handoff(): void
    {
        Http::fake([self::META_URL => Http::response(['messages' => [['id' => 'reply']]])]);
        $takeover = $this->staff('takeover', 1798502402);

        $this->postChanges($takeover)->assertNoContent(200);
        $this->postChanges($this->staff('resume', 1798502404, self::RESUME_MESSAGE))->assertNoContent(200);
        $this->postChanges($this->staff('delayed', 1798502403), $takeover)->assertNoContent(200);
        $this->postChanges($this->customer('before-resume', 1798502403))->assertNoContent(200);
        Http::assertNothingSent();
        $this->postChanges($this->customer('after-resume', 1798502405))->assertNoContent(200);

        Http::assertSentCount(1);
        $conversation = WhatsAppConversation::query()->sole();
        $this->assertSame(WhatsAppConversationMode::Automatic, $conversation->mode);
        $this->assertSame(3, $conversation->mode_version);
        $this->assertDatabaseCount('whatsapp_messages', 6);
    }

    public function test_a_manual_message_wins_over_a_resume_in_the_same_second(): void
    {
        $incoming = $this->customer('same-batch', 1798502401);
        $resume = $this->staff('resume', 1798502400, self::RESUME_MESSAGE);
        $takeover = $this->staff('takeover', 1798502400);

        $this->postChanges($incoming, $resume, $takeover)->assertNoContent(200);
        $this->postChanges($this->staff('another-resume', 1798502400, self::RESUME_MESSAGE))->assertNoContent(200);

        Http::assertNothingSent();
        $this->assertSame(WhatsAppConversationMode::Manual, WhatsAppConversation::query()->sole()->mode);
    }

    public function test_a_pending_reply_cannot_be_sent_after_an_out_of_order_staff_handoff(): void
    {
        Http::fake([self::META_URL => Http::response([], 429)]);
        $customer = $this->customer('queued', 1798502400);

        $this->postChanges($customer)->assertStatus(503);
        $this->postChanges($this->staff('resume', 1798502402, self::RESUME_MESSAGE))->assertNoContent(200);
        $this->postChanges($this->staff('delayed-takeover', 1798502401))->assertNoContent(200);
        $this->postChanges($customer)->assertNoContent(200);

        Http::assertSentCount(1);
        $this->assertDatabaseHas('whatsapp_messages', ['author_type' => 'bot', 'reply_status' => 'discarded']);
        $this->assertSame(WhatsAppConversationMode::Automatic, WhatsAppConversation::query()->sole()->mode);
    }

    public function test_the_staff_message_must_match_the_pilot_phone_and_recipient(): void
    {
        $this->postChanges(
            $this->staff('different-recipient', 1798502400, to: '573000000002'),
            $this->staff('different-phone', 1798502400, phoneNumberId: '100000000002'),
            $this->staff('unrecognized-bsuid', 1798502400, to: null),
        )->assertNoContent(200);

        $this->assertDatabaseCount('whatsapp_conversations', 0);
        $this->assertDatabaseCount('whatsapp_messages', 0);
        Http::assertNothingSent();
    }

    public function test_a_hidden_recipient_requires_a_previously_linked_bsuid_and_resume_is_opt_in(): void
    {
        WhatsAppConversation::create([
            'business_phone_number_id' => self::PHONE_NUMBER_ID,
            'customer_wa_id' => self::RECIPIENT,
            'customer_bsuid' => self::BSUID,
        ]);
        config(['services.whatsapp.resume_message' => null]);

        $this->postChanges($this->staff('echo', 1798502400, self::RESUME_MESSAGE, to: null))->assertNoContent(200);

        $this->assertDatabaseHas('whatsapp_messages', ['meta_message_id' => 'echo', 'author_type' => 'staff']);
        $this->assertSame(WhatsAppConversationMode::Manual, WhatsAppConversation::query()->sole()->mode);
        Http::assertNothingSent();
    }

    private function postChanges(array ...$changes): TestResponse
    {
        $body = json_encode([
            'object' => 'whatsapp_business_account',
            'entry' => [['changes' => $changes]],
        ], JSON_THROW_ON_ERROR);

        return $this->call('POST', self::URL, server: [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_X_HUB_SIGNATURE_256' => 'sha256='.hash_hmac('sha256', $body, 'pilot-test-app-secret'),
        ], content: $body);
    }

    private function customer(string $id, int $timestamp, string $body = 'Hola'): array
    {
        return [
            'field' => 'messages',
            'value' => [
                'metadata' => ['phone_number_id' => self::PHONE_NUMBER_ID],
                'messages' => [[
                    'from' => self::RECIPIENT,
                    'id' => $id,
                    'timestamp' => (string) $timestamp,
                    'type' => 'text',
                    'text' => ['body' => $body],
                ]],
            ],
        ];
    }

    private function staff(
        string $id,
        int $timestamp,
        string $body = 'Te atiendo yo.',
        ?string $to = self::RECIPIENT,
        string $phoneNumberId = self::PHONE_NUMBER_ID,
    ): array {
        return [
            'field' => 'smb_message_echoes',
            'value' => [
                'metadata' => ['phone_number_id' => $phoneNumberId],
                'message_echoes' => [[
                    'from' => '15550000001',
                    'to' => $to,
                    'to_user_id' => self::BSUID,
                    'id' => $id,
                    'timestamp' => (string) $timestamp,
                    'type' => 'text',
                    'text' => ['body' => $body],
                ]],
            ],
        ];
    }
}
