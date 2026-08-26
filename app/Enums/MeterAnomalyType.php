<?php

namespace App\Enums;

enum MeterAnomalyType: string
{
    case InvalidNegative = 'INVALID_NEGATIVE';
    case ZeroUsage = 'ZERO_USAGE';
    case HighUsage = 'HIGH_USAGE';
    case MissingReading = 'MISSING_READING';
    case ExtremeJump = 'EXTREME_JUMP';
    case Normal = 'NORMAL';
}
