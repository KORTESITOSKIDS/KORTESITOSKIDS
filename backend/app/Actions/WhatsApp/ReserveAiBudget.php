<?php

namespace App\Actions\WhatsApp;

use App\Exceptions\AiBudgetExhausted;
use App\Models\WhatsAppAiBudget;
use Illuminate\Support\Facades\DB;
use LogicException;

class ReserveAiBudget
{
    public function checkAvailable(int $minimumMicrousd): void
    {
        $limit = $this->monthlyLimit();
        $budget = WhatsAppAiBudget::query()->find($this->currentMonth());

        if (($budget->spent_microusd ?? 0) + ($budget->reserved_microusd ?? 0) + $minimumMicrousd > $limit) {
            throw new AiBudgetExhausted;
        }
    }

    public function reserve(int $amountMicrousd): string
    {
        $limit = $this->monthlyLimit();
        if ($amountMicrousd > $limit) {
            throw new AiBudgetExhausted;
        }

        $month = $this->currentMonth();
        WhatsAppAiBudget::query()->insertOrIgnore(['month_start' => $month]);

        $affected = WhatsAppAiBudget::query()->whereKey($month)
            ->whereRaw('spent_microusd + reserved_microusd <= ?', [$limit - $amountMicrousd])
            ->increment('reserved_microusd', $amountMicrousd);

        if ($affected !== 1) {
            throw new AiBudgetExhausted;
        }

        return $month;
    }

    public function settle(string $month, int $reservedMicrousd, int $spentMicrousd): void
    {
        $affected = WhatsAppAiBudget::query()->whereKey($month)
            ->where('reserved_microusd', '>=', $reservedMicrousd)
            ->decrement('reserved_microusd', $reservedMicrousd, [
                'spent_microusd' => DB::raw('spent_microusd + '.$spentMicrousd),
            ]);

        if ($affected !== 1) {
            throw new LogicException('The WhatsApp AI reservation could not be settled.');
        }
    }

    private function currentMonth(): string
    {
        return now(config('app.business_timezone'))->startOfMonth()->toDateString();
    }

    private function monthlyLimit(): int
    {
        $dollars = config('services.anthropic.monthly_budget_usd');

        if ((! is_string($dollars) && ! is_int($dollars))
            || ! preg_match('/\A([0-9]{1,12})(?:\.([0-9]{1,6}))?\z/', (string) $dollars, $parts)) {
            return 0;
        }

        return (int) $parts[1] * 1_000_000 + (int) str_pad($parts[2] ?? '', 6, '0');
    }
}
