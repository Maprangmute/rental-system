<?php

namespace App\Enums;

enum ContractStatus: string
{
    case Draft = 'DRAFT';
    case Reserved = 'RESERVED';
    case Active = 'ACTIVE';
    case Expiring = 'EXPIRING';
    case MoveOutPending = 'MOVE_OUT_PENDING';
    case Completed = 'COMPLETED';
    case Cancelled = 'CANCELLED';
}
