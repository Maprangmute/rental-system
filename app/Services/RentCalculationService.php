<?php

namespace App\Services;

use App\Enums\ProrateMethod;
use App\Models\BillingCycle;
use App\Models\Contract;
use Carbon\CarbonImmutable;

class RentCalculationService
{
    public function __construct(private readonly UtilityCalculationService $utilityCalculation) {}

    public function calculateMonthly(Contract $contract, BillingCycle $cycle): string
    {
        $periodStart = CarbonImmutable::parse($cycle->period_start);
        $periodEnd = CarbonImmutable::parse($cycle->period_end);
        $start = CarbonImmutable::parse($contract->start_date)->greaterThan($periodStart)
            ? CarbonImmutable::parse($contract->start_date)
            : $periodStart;

        if ($contract->prorate_method === ProrateMethod::NoProrate || $start->equalTo($periodStart)) {
            return $this->utilityCalculation->money($contract->monthly_rate ?? '0.00');
        }

        // Inclusive convention: a tenant starting on Sep 21 in a Sep 1-30 cycle pays Sep 21 through Sep 30 = 10 days.
        $chargeableDays = $start->diffInDays($periodEnd) + 1;

        $denominator = $contract->prorate_method === ProrateMethod::CalendarDays
            ? (string) $periodStart->daysInMonth
            : '30';

        $dailyRate = bcdiv($contract->monthly_rate ?? '0.00', $denominator, 6);

        return $this->utilityCalculation->money(bcmul($dailyRate, (string) $chargeableDays, 6));
    }
}
