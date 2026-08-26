<?php

namespace App\Enums;

enum ProrateMethod: string
{
    case Fixed30 = 'FIXED_30';
    case CalendarDays = 'CALENDAR_DAYS';
    case NoProrate = 'NO_PRORATE';
}
