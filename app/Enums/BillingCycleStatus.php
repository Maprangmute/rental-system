<?php

namespace App\Enums;

enum BillingCycleStatus: string
{
    case Draft = 'DRAFT';
    case MeterEntry = 'METER_ENTRY';
    case Review = 'REVIEW';
    case Confirmed = 'CONFIRMED';
    case Closed = 'CLOSED';
}
