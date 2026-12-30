<?php

namespace Tests\Feature\Models;

use App\Enums\WhatsAppConversationMode;
use App\Models\WhatsAppConversation;
use Illuminate\Database\QueryException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class WhatsAppConversationTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_new_chat_has_an_internal_uuid_and_starts_in_automatic_mode(): void
    {
        $this->freezeSecond();

        $conversation = WhatsAppConversation::create([
            'business_phone_number_id' => '10001',
            'customer_wa_id' => '573000000001',
        ])->refresh();

        $this->assertTrue(Str::isUuid($conversation->id));
        $this->assertSame(WhatsAppConversationMode::Automatic, $conversation->mode);
        $this->assertSame(1, $conversation->mode_version);
        $this->assertEquals(now(), $conversation->mode_changed_at);
        $this->assertNull($conversation->last_control_event_at);
    }

    public function test_a_chat_keeps_its_own_mode_for_each_business_number(): void
    {
        $customer = ['customer_bsuid' => 'CO.100001', 'customer_wa_id' => '573000000001'];
        $original = WhatsAppConversation::create(['business_phone_number_id' => '10001', ...$customer]);
        $other = WhatsAppConversation::create(['business_phone_number_id' => '10002', ...$customer]);

        $original->mode = WhatsAppConversationMode::Manual;
        $original->save();

        $found = WhatsAppConversation::query()
            ->where('business_phone_number_id', '10001')
            ->where('customer_bsuid', $customer['customer_bsuid'])
            ->sole();

        $this->assertSame($original->id, $found->id);
        $this->assertSame(WhatsAppConversationMode::Manual, $found->mode);
        $this->assertSame(WhatsAppConversationMode::Automatic, $other->refresh()->mode);
    }

    #[DataProvider('customerIdentifiers')]
    public function test_an_identifier_cannot_be_reused_within_the_same_business_number(string $field, string $value): void
    {
        $attributes = ['business_phone_number_id' => '10001', $field => $value];

        WhatsAppConversation::create($attributes);

        $this->expectException(UniqueConstraintViolationException::class);

        WhatsAppConversation::create($attributes);
    }

    public static function customerIdentifiers(): array
    {
        return [
            'business-scoped ID' => ['customer_bsuid', 'CO.100001'],
            'WhatsApp ID' => ['customer_wa_id', '573000000001'],
        ];
    }

    public function test_the_database_requires_at_least_one_customer_identifier(): void
    {
        $this->expectException(QueryException::class);
        $this->expectExceptionMessage('whatsapp_conversations_customer_identifier_check');

        WhatsAppConversation::create(['business_phone_number_id' => '10001']);
    }
}
