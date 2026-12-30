<?php

namespace App\Actions\WhatsApp;

class HandleWhatsAppEvent
{
    public function __construct(
        private RecordStaffMessage $recordStaffMessage,
        private ReplyToPilotMessage $replyToPilotMessage,
    ) {}

    public function handle(array $payload): bool
    {
        if (($payload['object'] ?? null) !== 'whatsapp_business_account') {
            return true;
        }

        $recipient = config('services.whatsapp.test_recipient');
        $phoneNumberId = config('services.whatsapp.phone_number_id');

        if (! is_string($recipient) || ! preg_match('/\A[1-9][0-9]{1,14}\z/', $recipient)
            || ! is_string($phoneNumberId) || strlen($phoneNumberId) > 32 || ! ctype_digit($phoneNumberId)) {
            return false;
        }

        $changes = array_filter(
            (array) data_get($payload, 'entry.*.changes.*'),
            fn (mixed $change): bool => data_get($change, 'value.metadata.phone_number_id') === $phoneNumberId,
        );

        foreach ($changes as $change) {
            if (data_get($change, 'field') !== 'smb_message_echoes') {
                continue;
            }

            foreach ((array) data_get($change, 'value.message_echoes') as $message) {
                if (is_array($message)) {
                    $this->recordStaffMessage->handle($message, $phoneNumberId, $recipient);
                }
            }
        }

        foreach ($changes as $change) {
            if (data_get($change, 'field') !== 'messages') {
                continue;
            }

            foreach ((array) data_get($change, 'value.messages') as $message) {
                if (is_array($message) && ! $this->replyToPilotMessage->handle($message, $phoneNumberId, $recipient)) {
                    return false;
                }
            }
        }

        return true;
    }
}
