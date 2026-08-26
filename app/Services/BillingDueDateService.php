<?php

namespace App\Services;

use App\Models\BillingCycle;
use App\Models\Contract;
use Carbon\CarbonImmutable;

class BillingDueDateService
{
    public function dueDate(Contract $contract, BillingCycle $cycle): CarbonImmutable
    {
        $nextMonth = CarbonImmutable::parse($cycle->period_end)->addDay()->startOfMonth();
        $day = min($contract->due_day, $nextMonth->daysInMonth);

        return $nextMonth->day($day);
    }
}
