<?php

namespace App\Enums;

enum PaymentScheduleStatus: string
{
    case Pending = 'PENDING';
    case Partial = 'PARTIAL';
    case Paid = 'PAID';
    case Overdue = 'OVERDUE';
    case Waived = 'WAIVED';
}
