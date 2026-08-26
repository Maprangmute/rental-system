<?php

namespace App\Enums;

enum PaymentStatus: string
{
    case Pending = 'PENDING';
    case Verified = 'VERIFIED';
    case Completed = 'COMPLETED';
    case Reversed = 'REVERSED';
    case Cancelled = 'CANCELLED';
}
