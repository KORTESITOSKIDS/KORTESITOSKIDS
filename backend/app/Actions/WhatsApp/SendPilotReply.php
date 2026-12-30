<?php

namespace App\Actions\WhatsApp;

use App\Enums\WhatsAppReplyStatus;
use App\Integrations\WhatsApp\WhatsAppClient;
use App\Models\WhatsAppMessage;
use Illuminate\Support\Facades\DB;

class SendPilotReply
{
    public function __construct(private WhatsAppClient $client) {}

    public function handle(WhatsAppMessage $reply, string $recipient): bool
    {
        $claimed = $this->claim($reply);
        if ($claimed === null) {
            return true;
        }

        [$status, $metaMessageId] = $this->client->sendText(
            $claimed->conversation->business_phone_number_id,
            $recipient,
            $claimed->body,
        );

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
            if ($conversation->mode_version !== $source->mode_version
                || ! $conversation->allowsReplyAt($source->meta_occurred_at)) {
                $current->update(['reply_status' => WhatsAppReplyStatus::Discarded]);

                return null;
            }

            $current->update(['reply_status' => WhatsAppReplyStatus::Sending, 'send_started_at' => now()]);

            return $current->setRelation('conversation', $conversation);
        }, attempts: 3);
    }
}
