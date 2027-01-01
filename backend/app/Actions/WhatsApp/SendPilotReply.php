<?php

namespace App\Actions\WhatsApp;

use App\Enums\WhatsAppConversationMode;
use App\Enums\WhatsAppReplyStatus;
use App\Integrations\WhatsApp\WhatsAppClient;
use App\Models\WhatsAppMessage;
use Illuminate\Support\Facades\DB;

class SendPilotReply
{
    private const DEFAULT_BUTTON_LABEL = 'Cómo llegar';

    public function __construct(private WhatsAppClient $client) {}

    public function handle(WhatsAppMessage $reply, string $recipient): bool
    {
        $claimed = $this->claim($reply);
        if ($claimed === null) {
            return true;
        }

        $phoneNumberId = $claimed->conversation->business_phone_number_id;
        [$status, $metaMessageId] = $claimed->button_url === null
            ? $this->client->sendText($phoneNumberId, $recipient, $claimed->body)
            : $this->client->sendWithButton($phoneNumberId, $recipient, $claimed->body, $claimed->button_label ?? self::DEFAULT_BUTTON_LABEL, $claimed->button_url);

        WhatsAppMessage::query()->whereKey($claimed->id)
            ->whereIn('reply_status', [WhatsAppReplyStatus::Sending->value, WhatsAppReplyStatus::DeliveryUnknown->value])
            ->update(['reply_status' => $status->value, 'meta_message_id' => $metaMessageId]);

        return $status !== WhatsAppReplyStatus::Pending;
    }

    private function claim(WhatsAppMessage $reply): ?WhatsAppMessage
    {
        return DB::transaction(function () use ($reply): ?WhatsAppMessage {
            $conversation = $reply->conversation()->lockForUpdate()->firstOrFail();
            $current = WhatsAppMessage::query()->lockForUpdate()->findOrFail($reply->id);

            if ($current->reply_status === WhatsAppReplyStatus::Sending
                && $current->send_started_at?->lessThanOrEqualTo(now()->subMinute())) {
                $current->update(['reply_status' => WhatsAppReplyStatus::DeliveryUnknown]);
            }

            if ($current->reply_status !== WhatsAppReplyStatus::Pending || $current->body === null) {
                return null;
            }

            $source = $current->replyToMessage()->firstOrFail();
            $allowed = $current->is_handoff
                ? $conversation->mode === WhatsAppConversationMode::Manual && $conversation->mode_version === $source->mode_version + 1
                : $conversation->mode_version === $source->mode_version && $conversation->allowsReplyAt($source->meta_occurred_at);
            if (! $allowed) {
                $current->update(['reply_status' => WhatsAppReplyStatus::Discarded]);

                return null;
            }

            $current->update(['reply_status' => WhatsAppReplyStatus::Sending, 'send_started_at' => now()]);

            return $current->setRelation('conversation', $conversation);
        }, attempts: 3);
    }
}
