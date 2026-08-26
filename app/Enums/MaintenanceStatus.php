<?php

namespace App\Enums;

enum MaintenanceStatus: string
{
    case Open = 'OPEN';
    case InProgress = 'IN_PROGRESS';
    case Completed = 'COMPLETED';
    case Cancelled = 'CANCELLED';
}
