<?php

namespace App\Enums;

enum RoomStatus: string
{
    case Vacant = 'VACANT';
    case Occupied = 'OCCUPIED';
    case Cleaning = 'CLEANING';
    case Maintenance = 'MAINTENANCE';
    case Inactive = 'INACTIVE';
}
