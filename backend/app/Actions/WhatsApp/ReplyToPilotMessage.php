<?php

namespace App\Actions\WhatsApp;

use App\Enums\WhatsAppConversationMode;
use App\Enums\WhatsAppMessageAuthor;
use App\Enums\WhatsAppReplyStatus;
use App\Integrations\Anthropic\ClaudeClient;
use App\Jobs\ReplyToWhatsAppMessage;
use App\Models\WhatsAppConversation;
use App\Models\WhatsAppMessage;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\DB;

class ReplyToPilotMessage
{
    public function __construct(
        private ResolveConversation $resolveConversation,
        private SendPilotReply $sendPilotReply,
        private SwitchConversationMode $switchMode,
    ) {}

    public function handle(array $message, string $phoneNumberId, array $recipients): bool
    {
        $recipient = data_get($message, 'from');
        $messageId = data_get($message, 'id');
        $body = data_get($message, 'text.body');

        if (! in_array($recipient, $recipients, true)
            || data_get($message, 'type') !== 'text'
            || ! is_string($messageId) || $messageId === '' || strlen($messageId) > 255
            || ! is_string($body) || trim($body) === '') {
            return true;
        }

        $bsuid = data_get($message, 'from_user_id');
        if (! is_string($bsuid) || ! preg_match('/\A[A-Za-z0-9._-]{1,132}\z/', $bsuid)) {
            $bsuid = null;
        }

        $timestamp = data_get($message, 'timestamp');
        $occurredAt = is_string($timestamp) && strlen($timestamp) <= 10 && ctype_digit($timestamp)
            ? Carbon::createFromTimestampUTC((int) $timestamp)
            : null;

        $conversation = $this->resolveConversation->handle($phoneNumberId, $recipient, $bsuid);
        $useClaude = ClaudeClient::pilotEnabled();
        $reply = $conversation === null ? null : $this->recordMessage($conversation, $messageId, $body, $occurredAt, $useClaude);

        return $useClaude || $reply === null || $this->sendPilotReply->handle($reply, $recipient);
    }

    private function recordMessage(WhatsAppConversation $conversation, string $messageId, string $body, ?Carbon $occurredAt, bool $useClaude): ?WhatsAppMessage
    {
        return DB::transaction(function () use ($conversation, $messageId, $body, $occurredAt, $useClaude): ?WhatsAppMessage {
            $current = WhatsAppConversation::query()->lockForUpdate()->findOrFail($conversation->id);
            $message = WhatsAppMessage::query()->firstOrCreate(['meta_message_id' => $messageId], [
                'conversation_id' => $current->id,
                'author_type' => WhatsAppMessageAuthor::Customer,
                'body' => $body,
                'mode_version' => $current->mode_version,
                'meta_occurred_at' => $occurredAt,
            ]);

            if ($message->conversation_id !== $current->id || $message->author_type !== WhatsAppMessageAuthor::Customer) {
                return null;
            }

            if (! $message->wasRecentlyCreated) {
                return WhatsAppMessage::query()
                    ->where('conversation_id', $current->id)
                    ->where('reply_to_message_id', $message->id)
                    ->where('author_type', WhatsAppMessageAuthor::Bot)
                    ->first();
            }

            if (! $current->allowsReplyAt($occurredAt)) {
                return null;
            }

            $handOff = HandOffToStaff::requested($body);
            if ($handOff) {
                $this->switchMode->handle($current, WhatsAppConversationMode::Manual, $occurredAt);
            }

            $reply = WhatsAppMessage::create([
                'conversation_id' => $current->id,
                'reply_to_message_id' => $message->id,
                'author_type' => WhatsAppMessageAuthor::Bot,
                'body' => match (true) {
                    $handOff => HandOffToStaff::MESSAGE,
                    $useClaude => null,
                    default => '¡Hola! Soy el asistente de Kortesitos Kids.',
                },
                'is_handoff' => $handOff,
                'reply_status' => WhatsAppReplyStatus::Pending,
            ]);

            if ($useClaude) {
                Bus::dispatch(new ReplyToWhatsAppMessage($reply->id));
            }

            return $reply;
        }, attempts: 3);
    }
}
