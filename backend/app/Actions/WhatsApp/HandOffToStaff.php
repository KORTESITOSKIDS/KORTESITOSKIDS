<?php

namespace App\Actions\WhatsApp;

use App\Enums\WhatsAppConversationMode;
use App\Enums\WhatsAppReplyStatus;
use App\Models\WhatsAppConversation;
use App\Models\WhatsAppMessage;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class HandOffToStaff
{
    public const MESSAGE = 'Listo, una persona del equipo te va a responder por este chat en cuanto pueda.';

    private const PHRASES = '/\b(?:hablar|comunicarme|comunicar)\s+con\s+(?:alguien|una\s+persona|un\s+humano|un\s+asesor|una\s+asesora)\b
        |\batencion\s+humana\b/x';

    public function __construct(private SwitchConversationMode $switchMode) {}

    public static function requested(string $body): bool
    {
        return preg_match(self::PHRASES, Str::lower(Str::ascii($body))) === 1;
    }

    public function handle(WhatsAppMessage $reply): void
    {
        DB::transaction(function () use ($reply): void {
            $conversation = WhatsAppConversation::query()->lockForUpdate()->findOrFail($reply->conversation_id);
            $current = WhatsAppMessage::query()->lockForUpdate()->findOrFail($reply->id);

            if ($current->reply_status !== WhatsAppReplyStatus::Pending || $current->body !== null) {
                return;
            }

            $source = $current->replyToMessage()->firstOrFail();
            if ($conversation->mode_version !== $source->mode_version
                || ! $conversation->allowsReplyAt($source->meta_occurred_at)) {
                $current->update(['reply_status' => WhatsAppReplyStatus::Discarded]);

                return;
            }

            $this->switchMode->handle($conversation, WhatsAppConversationMode::Manual, $source->meta_occurred_at, $current->id);
            $current->update(['body' => self::MESSAGE, 'is_handoff' => true]);
        }, attempts: 3);
    }
}
