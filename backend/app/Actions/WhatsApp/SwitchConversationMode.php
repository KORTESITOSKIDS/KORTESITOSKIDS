<?php

namespace App\Actions\WhatsApp;

use App\Enums\WhatsAppConversationMode;
use App\Enums\WhatsAppMessageAuthor;
use App\Enums\WhatsAppReplyStatus;
use App\Models\WhatsAppConversation;
use App\Models\WhatsAppMessage;
use Carbon\CarbonInterface;

class SwitchConversationMode
{
    /** Runs inside a transaction that already locked the conversation. */
    public function handle(
        WhatsAppConversation $conversation,
        WhatsAppConversationMode $mode,
        ?CarbonInterface $controlAt,
        ?string $keepReplyId = null,
    ): void {
        if ($controlAt !== null
            && ($conversation->last_control_event_at === null || $controlAt->greaterThan($conversation->last_control_event_at))) {
            $conversation->last_control_event_at = $controlAt;
        }

        if ($conversation->mode !== $mode) {
            $conversation->mode = $mode;
            $conversation->mode_version++;
            $conversation->mode_changed_at = now();
        }

        $conversation->save();

        if ($mode === WhatsAppConversationMode::Manual) {
            WhatsAppMessage::query()
                ->where('conversation_id', $conversation->id)
                ->where('author_type', WhatsAppMessageAuthor::Bot)
                ->where('reply_status', WhatsAppReplyStatus::Pending)
                ->when($keepReplyId !== null, fn ($query) => $query->whereKeyNot($keepReplyId))
                ->update(['reply_status' => WhatsAppReplyStatus::Discarded->value]);
        }
    }
}
