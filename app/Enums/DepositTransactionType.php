<?php

namespace App\Enums;

enum DepositTransactionType: string
{
    case Received = 'RECEIVED';
    case Deduction = 'DEDUCTION';
    case Refund = 'REFUND';
    case Adjustment = 'ADJUSTMENT';
}
