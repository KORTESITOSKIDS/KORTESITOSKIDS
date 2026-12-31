<?php

namespace Tests\Feature\Models;

use App\Enums\WhatsAppMessageAuthor;
use App\Enums\WhatsAppReplyStatus;
use App\Models\WhatsAppConversation;
use App\Models\WhatsAppMessage;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WhatsAppMessageTest extends TestCase
{
    use RefreshDatabase;

    public function test_only_one_bot_reply_can_reference_the_same_customer_message(): void
    {
        $conversation = WhatsAppConversation::create([
            'business_phone_number_id' => '10001',
            'customer_wa_id' => '573000000001',
        ]);
        $customerMessage = WhatsAppMessage::create([
            'conversation_id' => $conversation->id,
            'author_type' => WhatsAppMessageAuthor::Customer,
            'meta_message_id' => 'wamid.customer',
            'body' => 'Hola',
            'mode_version' => 1,
        ]);
        $reply = [
            'conversation_id' => $conversation->id,
            'reply_to_message_id' => $customerMessage->id,
        ];

        WhatsAppMessage::create([
            ...$reply,
            'author_type' => WhatsAppMessageAuthor::Staff,
            'meta_message_id' => 'wamid.staff',
            'body' => 'Hola, atiende el equipo.',
        ]);

        $botReply = [
            ...$reply,
            'author_type' => WhatsAppMessageAuthor::Bot,
            'reply_status' => WhatsAppReplyStatus::Pending,
        ];
        WhatsAppMessage::create($botReply);
        $this->assertDatabaseCount('whatsapp_messages', 3);

        $this->expectException(UniqueConstraintViolationException::class);
        WhatsAppMessage::create($botReply);
    }
}
