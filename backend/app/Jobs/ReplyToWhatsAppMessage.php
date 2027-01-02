<?php

namespace App\Jobs;

use App\Actions\WhatsApp\ChatHistory;
use App\Actions\WhatsApp\GenerateWhatsAppReply;
use App\Actions\WhatsApp\HandOffToStaff;
use App\Actions\WhatsApp\SendPilotReply;
use App\Enums\WhatsAppMessageAuthor;
use App\Enums\WhatsAppReplyStatus;
use App\Models\WhatsAppMessage;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class ReplyToWhatsAppMessage implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public int $timeout = 45;

    public function __construct(public readonly string $replyId)
    {
        $this->onConnection('whatsapp')->onQueue('whatsapp')->beforeCommit();
    }

    public function handle(GenerateWhatsAppReply $generate, SendPilotReply $send, HandOffToStaff $handOff, ChatHistory $history): void
    {
        $reply = WhatsAppMessage::query()->with('conversation', 'replyToMessage')->find($this->replyId);

        if ($reply === null || $reply->author_type !== WhatsAppMessageAuthor::Bot
            || ! in_array($reply->reply_status, [WhatsAppReplyStatus::Pending, WhatsAppReplyStatus::Sending], true)) {
            return;
        }

        $conversation = $reply->conversation;
        $recipient = $conversation->customer_wa_id;
        if (! is_string($recipient)
            || ! in_array($recipient, (array) config('services.whatsapp.test_recipients'), true)
            || $conversation->business_phone_number_id !== config('services.whatsapp.phone_number_id')
            || ! config('services.whatsapp.pilot_enabled')) {
            $this->updatePending(['reply_status' => WhatsAppReplyStatus::Discarded->value]);

            return;
        }

        if ($reply->reply_status === WhatsAppReplyStatus::Sending) {
            $send->handle($reply, $recipient);

            return;
        }

        if (! $reply->is_handoff) {
            $source = $reply->replyToMessage;
            if ($source === null || $conversation->mode_version !== $source->mode_version
                || ! $conversation->allowsReplyAt($source->meta_occurred_at)) {
                $this->updatePending(['reply_status' => WhatsAppReplyStatus::Discarded->value]);

                return;
            }

            if ($reply->body === null) {
                $generated = $generate->handle($source->body ?? '', $history->before($source));
                if ($generated['handoff']) {
                    $handOff->handle($reply);
                } else {
                    $this->updatePending([
                        'body' => $generated['body'],
                        'button_url' => $generated['button_url'],
                        'button_label' => $generated['button_label'],
                    ], onlyWithoutBody: true);
                }
            }
        }

        if (! $send->handle($reply, $recipient)) {
            $this->release(15);
        }
    }

    public function failed(): void
    {
        $this->updatePending(['reply_status' => WhatsAppReplyStatus::Failed->value]);
    }

    private function updatePending(array $attributes, bool $onlyWithoutBody = false): void
    {
        WhatsAppMessage::query()->whereKey($this->replyId)
            ->where('reply_status', WhatsAppReplyStatus::Pending)
            ->when($onlyWithoutBody, fn ($query) => $query->whereNull('body'))
            ->update($attributes);
    }
}
