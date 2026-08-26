<?php

namespace App\Enums;

enum OccupantRelationship: string
{
    case Spouse = 'SPOUSE';
    case Child = 'CHILD';
    case Parent = 'PARENT';
    case Relative = 'RELATIVE';
    case Friend = 'FRIEND';
    case Coworker = 'COWORKER';
    case Other = 'OTHER';
}
