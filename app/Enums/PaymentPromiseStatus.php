<?php

namespace App\Enums;

enum PaymentPromiseStatus: string
{
    case Active = 'ACTIVE';
    case Fulfilled = 'FULFILLED';
    case Broken = 'BROKEN';
    case Cancelled = 'CANCELLED';
}
