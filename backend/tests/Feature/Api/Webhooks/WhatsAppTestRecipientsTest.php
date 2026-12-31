<?php

namespace Tests\Feature\Api\Webhooks;

use App\Enums\WhatsAppConversationMode;
use App\Models\WhatsAppConversation;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class WhatsAppTestRecipientsTest extends TestCase
{
    use RefreshDatabase;

    private const URL = '/api/webhooks/whatsapp';

    private const PHONE_NUMBER_ID = '100000000001';

    private const META_URL = 'https://graph.facebook.com/v25.0/'.self::PHONE_NUMBER_ID.'/messages';

    private const FIRST = '573000000001';

    private const SECOND = '573000000002';

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'services.whatsapp.pilot_enabled' => true,
            'services.whatsapp.test_recipients' => [self::FIRST, self::SECOND],
            'services.whatsapp.phone_number_id' => self::PHONE_NUMBER_ID,
            'services.whatsapp.access_token' => 'pilot-test-access-token',
            'services.whatsapp.app_secret' => 'pilot-test-app-secret',
            'services.whatsapp.graph_version' => 'v25.0',
        ]);

        Http::preventStrayRequests();
    }

    public function test_the_setting_reads_numbers_separated_by_commas(): void
    {
        $_SERVER['WHATSAPP_TEST_RECIPIENT'] = ' 573000000001, 573000000002,';

        try {
            $services = require config_path('services.php');
        } finally {
            unset($_SERVER['WHATSAPP_TEST_RECIPIENT']);
        }

        $this->assertSame([self::FIRST, self::SECOND], $services['whatsapp']['test_recipients']);
    }

    public function test_every_listed_number_gets_its_own_reply(): void
    {
        Http::fake([self::META_URL => Http::sequence()
            ->push(['messages' => [['id' => 'wamid.reply-first']]])
            ->push(['messages' => [['id' => 'wamid.reply-second']]])]);

        $this->postChanges($this->customer(self::FIRST, 'wamid.first'))->assertNoContent(200);
        $this->postChanges($this->customer(self::SECOND, 'wamid.second'))->assertNoContent(200);

        Http::assertSentCount(2);
        Http::assertSent(fn (Request $request): bool => $request->data()['to'] === self::FIRST);
        Http::assertSent(fn (Request $request): bool => $request->data()['to'] === self::SECOND);
        $this->assertDatabaseCount('whatsapp_conversations', 2);
    }

    public function test_a_number_outside_the_list_is_ignored(): void
    {
        $this->postChanges($this->customer('573000000003', 'wamid.outsider'))->assertNoContent(200);

        Http::assertNothingSent();
        $this->assertDatabaseEmpty('whatsapp_conversations');
        $this->assertDatabaseEmpty('whatsapp_messages');
    }

    public function test_a_staff_takeover_pauses_only_its_own_chat(): void
    {
        Http::fake([self::META_URL => Http::response(['messages' => [['id' => 'wamid.reply-second']]])]);

        $this->postChanges($this->staff(self::FIRST, 'wamid.takeover'))->assertNoContent(200);
        $this->postChanges($this->customer(self::FIRST, 'wamid.first'))->assertNoContent(200);
        $this->postChanges($this->customer(self::SECOND, 'wamid.second'))->assertNoContent(200);

        Http::assertSentCount(1);
        Http::assertSent(fn (Request $request): bool => $request->data()['to'] === self::SECOND);
        $mode = fn (string $number): WhatsAppConversationMode => WhatsAppConversation::query()
            ->where('customer_wa_id', $number)->sole()->mode;
        $this->assertSame(WhatsAppConversationMode::Manual, $mode(self::FIRST));
        $this->assertSame(WhatsAppConversationMode::Automatic, $mode(self::SECOND));
    }

    public function test_an_invalid_list_keeps_the_webhook_from_saving_messages(): void
    {
        $invalidLists = [
            [],
            [self::FIRST, 'not-a-number'],
            ['573000000001', '573000000002', '573000000003', '573000000004', '573000000005', '573000000006'],
        ];

        foreach ($invalidLists as $recipients) {
            config(['services.whatsapp.test_recipients' => $recipients]);

            $this->postChanges($this->customer(self::FIRST, 'wamid.first'))->assertStatus(503);
        }

        Http::assertNothingSent();
        $this->assertDatabaseEmpty('whatsapp_messages');
    }

    private function postChanges(array $change): TestResponse
    {
        $body = json_encode([
            'object' => 'whatsapp_business_account',
            'entry' => [['changes' => [$change]]],
        ], JSON_THROW_ON_ERROR);

        return $this->call('POST', self::URL, server: [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_X_HUB_SIGNATURE_256' => 'sha256='.hash_hmac('sha256', $body, 'pilot-test-app-secret'),
        ], content: $body);
    }

    private function customer(string $from, string $id): array
    {
        return [
            'field' => 'messages',
            'value' => [
                'metadata' => ['phone_number_id' => self::PHONE_NUMBER_ID],
                'messages' => [[
                    'from' => $from,
                    'id' => $id,
                    'timestamp' => '1798502401',
                    'type' => 'text',
                    'text' => ['body' => 'Hola'],
                ]],
            ],
        ];
    }

    private function staff(string $to, string $id): array
    {
        return [
            'field' => 'smb_message_echoes',
            'value' => [
                'metadata' => ['phone_number_id' => self::PHONE_NUMBER_ID],
                'message_echoes' => [[
                    'from' => '15550000001',
                    'to' => $to,
                    'id' => $id,
                    'timestamp' => '1798502400',
                    'type' => 'text',
                    'text' => ['body' => 'Te atiendo yo.'],
                ]],
            ],
        ];
    }
}
