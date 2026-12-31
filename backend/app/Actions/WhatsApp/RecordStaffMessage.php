<?php

namespace App\Actions\WhatsApp;

use App\Enums\WhatsAppConversationMode;
use App\Enums\WhatsAppMessageAuthor;
use App\Enums\WhatsAppReplyStatus;
use App\Models\WhatsAppConversation;
use App\Models\WhatsAppMessage;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class RecordStaffMessage
{
    public function __construct(private ResolveConversation $resolveConversation) {}

    public function handle(array $message, string $phoneNumberId, array $recipients): void
    {
        $messageId = data_get($message, 'id');
        $type = data_get($message, 'type');
        $timestamp = data_get($message, 'timestamp');

        if (! is_string($messageId) || $messageId === '' || strlen($messageId) > 255
            || ! is_string($type) || $type === '' || in_array($type, ['edit', 'revoke'], true)
            || ! is_string($timestamp) || strlen($timestamp) > 10 || ! ctype_digit($timestamp)) {
            return;
        }

        $to = data_get($message, 'to');
        $bsuid = data_get($message, 'to_user_id');
        if (! is_string($bsuid) || ! preg_match('/\A[A-Za-z0-9._-]{1,132}\z/', $bsuid)) {
            $bsuid = null;
        }

        if (in_array($to, $recipients, true)) {
            $conversation = $this->resolveConversation->handle($phoneNumberId, $to, $bsuid);
        } elseif ($to === null && $bsuid !== null) {
            $conversation = WhatsAppConversation::query()
                ->where('business_phone_number_id', $phoneNumberId)
                ->whereIn('customer_wa_id', $recipients)
                ->where('customer_bsuid', $bsuid)
                ->first();
        } else {
            return;
        }

        if ($conversation === null) {
            return;
        }

        $text = $type === 'text' ? data_get($message, 'text.body') : null;
        $body = is_string($text) ? $text : null;
        $occurredAt = Carbon::createFromTimestampUTC((int) $timestamp);
        $resumeMessage = config('services.whatsapp.resume_message');
        $nextMode = is_string($resumeMessage) && trim($resumeMessage) !== '' && trim($body ?? '') === trim($resumeMessage)
            ? WhatsAppConversationMode::Automatic
            : WhatsAppConversationMode::Manual;

        DB::transaction(function () use ($conversation, $messageId, $body, $occurredAt, $nextMode): void {
            $current = WhatsAppConversation::query()->lockForUpdate()->findOrFail($conversation->id);
            $message = WhatsAppMessage::query()->firstOrCreate(['meta_message_id' => $messageId], [
                'conversation_id' => $current->id,
                'author_type' => WhatsAppMessageAuthor::Staff,
                'body' => $body,
                'meta_occurred_at' => $occurredAt,
            ]);

            if (! $message->wasRecentlyCreated) {
                return;
            }

            $lastControlEventAt = $current->last_control_event_at;
            if ($lastControlEventAt !== null
                && ($occurredAt->lessThan($lastControlEventAt)
                    || ($occurredAt->equalTo($lastControlEventAt) && $nextMode === WhatsAppConversationMode::Automatic))) {
                return;
            }

            $current->last_control_event_at = $occurredAt;

            if ($current->mode !== $nextMode) {
                $current->mode = $nextMode;
                $current->mode_version++;
                $current->mode_changed_at = now();
            }

            $current->save();

            if ($nextMode === WhatsAppConversationMode::Manual) {
                WhatsAppMessage::query()
                    ->where('conversation_id', $current->id)
                    ->where('author_type', WhatsAppMessageAuthor::Bot)
                    ->where('reply_status', WhatsAppReplyStatus::Pending)
                    ->update(['reply_status' => WhatsAppReplyStatus::Discarded->value]);
            }
        }, attempts: 3);
    }
}
