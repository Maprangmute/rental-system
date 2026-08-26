<?php

namespace App\Enums;

enum DepositStatus: string
{
    case Pending = 'PENDING';
    case Partial = 'PARTIAL';
    case Held = 'HELD';
    case Refunded = 'REFUNDED';
    case Closed = 'CLOSED';
}
