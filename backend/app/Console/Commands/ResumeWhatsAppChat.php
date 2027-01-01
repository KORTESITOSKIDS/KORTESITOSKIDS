<?php

namespace App\Console\Commands;

use App\Actions\WhatsApp\SwitchConversationMode;
use App\Enums\WhatsAppConversationMode;
use App\Models\WhatsAppConversation;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class ResumeWhatsAppChat extends Command
{
    protected $signature = 'whatsapp:resume {number : Número del chat de prueba, con el código del país}';

    protected $description = 'Devuelve al bot un chat de prueba que atiende el equipo';

    public function handle(SwitchConversationMode $switchMode): int
    {
        $number = preg_replace('/\D/', '', (string) $this->argument('number'));
        $phoneNumberId = config('services.whatsapp.phone_number_id');

        if (! is_string($phoneNumberId) || ! in_array($number, (array) config('services.whatsapp.test_recipients'), true)) {
            $this->components->error('Ese número no está en la lista de prueba.');

            return self::FAILURE;
        }

        $resumed = DB::transaction(function () use ($number, $phoneNumberId, $switchMode): ?bool {
            $conversation = WhatsAppConversation::query()
                ->where('business_phone_number_id', $phoneNumberId)
                ->where('customer_wa_id', $number)
                ->lockForUpdate()
                ->first();

            if ($conversation === null) {
                return null;
            }

            if ($conversation->mode === WhatsAppConversationMode::Automatic) {
                return false;
            }

            $switchMode->handle($conversation, WhatsAppConversationMode::Automatic, null);

            return true;
        }, attempts: 3);

        if ($resumed === null) {
            $this->components->error('Ese número todavía no tiene un chat con el bot.');

            return self::FAILURE;
        }

        $this->components->info($resumed ? 'Listo: el bot vuelve a responder en ese chat.' : 'Ese chat ya lo atendía el bot.');

        return self::SUCCESS;
    }
}
