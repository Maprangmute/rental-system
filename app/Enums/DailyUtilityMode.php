<?php

namespace App\Enums;

enum DailyUtilityMode: string
{
    case FixedPackage = 'FIXED_PACKAGE';
    case DailyPlusUtilities = 'DAILY_PLUS_UTILITIES';
}
