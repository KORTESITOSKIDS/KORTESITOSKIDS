<?php

namespace Tests\Feature\Api\Webhooks;

use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class WhatsAppWebhookTest extends TestCase
{
    private const URL = '/api/webhooks/whatsapp';

    private const META_URL = 'https://graph.facebook.com/v25.0/100000000001/messages';

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'services.whatsapp.pilot_enabled' => true,
            'services.whatsapp.test_recipient' => '573000000001',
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
    }

    public function test_meta_can_retry_an_event_after_a_failed_send(): void
    {
        Http::fake([
            self::META_URL => Http::sequence()
                ->push(['error' => ['message' => 'Unavailable']], 503)
                ->push(['messages' => [['id' => 'wamid.outbound']]]),
        ]);

        $event = $this->event();

        $this->postEvent($event)->assertServiceUnavailable();
        $this->postEvent($event)->assertNoContent(200);
        $this->postEvent($event)->assertNoContent(200);

        Http::assertSentCount(2);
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
    ): array {
        return [
            'object' => 'whatsapp_business_account',
            'entry' => [[
                'changes' => [[
                    'field' => 'messages',
                    'value' => [
                        'metadata' => ['phone_number_id' => $phoneNumberId],
                        'messages' => [[
                            'id' => 'wamid.pilot',
                            'from' => $sender,
                            'type' => $type,
                            'text' => ['body' => 'Hola'],
                        ]],
                    ],
                ]],
            ]],
        ];
    }
}
