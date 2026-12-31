<?php

namespace App\Actions\WhatsApp;

use App\Models\WhatsAppConversation;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class ResolveConversation
{
    public function handle(string $phoneNumberId, string $waId, ?string $bsuid): ?WhatsAppConversation
    {
        try {
            return $this->resolve($phoneNumberId, $waId, $bsuid);
        } catch (UniqueConstraintViolationException) {
            return $this->resolve($phoneNumberId, $waId, $bsuid);
        }
    }

    private function resolve(string $phoneNumberId, string $waId, ?string $bsuid): ?WhatsAppConversation
    {
        return DB::transaction(function () use ($phoneNumberId, $waId, $bsuid): ?WhatsAppConversation {
            $matches = WhatsAppConversation::query()
                ->where('business_phone_number_id', $phoneNumberId)
                ->where(function (Builder $query) use ($waId, $bsuid): void {
                    $query->where('customer_wa_id', $waId);

                    if ($bsuid !== null) {
                        $query->orWhere('customer_bsuid', $bsuid);
                    }
                })
                ->orderBy('id')
                ->lockForUpdate()
                ->get();

            if ($matches->isEmpty()) {
                return WhatsAppConversation::create([
                    'business_phone_number_id' => $phoneNumberId,
                    'customer_wa_id' => $waId,
                    'customer_bsuid' => $bsuid,
                ]);
            }

            $conversation = $matches->first();

            if ($matches->count() > 1
                || ($conversation->customer_wa_id !== null && $conversation->customer_wa_id !== $waId)
                || ($bsuid !== null && $conversation->customer_bsuid !== null && $conversation->customer_bsuid !== $bsuid)) {
                Log::warning('WhatsApp pilot customer identifiers conflict.');

                return null;
            }

            $conversation->fill([
                'customer_wa_id' => $waId,
                'customer_bsuid' => $conversation->customer_bsuid ?? $bsuid,
            ]);

            if ($conversation->isDirty()) {
                $conversation->save();
            }

            return $conversation;
        }, attempts: 3);
    }
}
