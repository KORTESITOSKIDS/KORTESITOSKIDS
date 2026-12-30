<?php

namespace Tests\Feature\Actions\WhatsApp;

use App\Actions\WhatsApp\ReserveAiBudget;
use App\Exceptions\AiBudgetExhausted;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class ReserveAiBudgetTest extends TestCase
{
    use RefreshDatabase;

    public function test_overlapping_reservations_share_the_monthly_limit(): void
    {
        config(['services.anthropic.monthly_budget_usd' => '0.000500']);
        $first = app(ReserveAiBudget::class);
        $second = app(ReserveAiBudget::class);
        $month = $first->reserve(300);

        try {
            $second->reserve(300);
            $this->fail('The second chat should not be allowed to overspend.');
        } catch (AiBudgetExhausted) {
            $this->assertDatabaseHas('whatsapp_ai_budgets', [
                'month_start' => $month,
                'spent_microusd' => 0,
                'reserved_microusd' => 300,
            ]);
        }

        $first->settle($month, 300, 150);
        $this->assertSame($month, $second->reserve(350));
        $this->assertDatabaseHas('whatsapp_ai_budgets', [
            'month_start' => $month,
            'spent_microusd' => 150,
            'reserved_microusd' => 350,
        ]);
    }

    public function test_a_request_finishing_after_midnight_is_settled_in_its_original_month(): void
    {
        config(['services.anthropic.monthly_budget_usd' => '0.000500']);
        $budget = app(ReserveAiBudget::class);

        $this->travelTo(Carbon::parse('2027-01-01T04:59:59Z'));
        $previousMonth = $budget->reserve(500);
        $this->travelTo(Carbon::parse('2027-01-01T05:00:01Z'));
        $currentMonth = $budget->reserve(500);
        $budget->settle($previousMonth, 500, 140);

        $this->assertSame('2026-12-01', $previousMonth);
        $this->assertSame('2027-01-01', $currentMonth);
        $this->assertDatabaseHas('whatsapp_ai_budgets', [
            'month_start' => '2026-12-01',
            'spent_microusd' => 140,
            'reserved_microusd' => 0,
        ]);
        $this->assertDatabaseHas('whatsapp_ai_budgets', [
            'month_start' => '2027-01-01',
            'spent_microusd' => 0,
            'reserved_microusd' => 500,
        ]);
    }
}
