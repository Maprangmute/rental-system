<?php

namespace App\Enums;

enum BillingItemType: string
{
    case Rent = 'RENT';
    case Electricity = 'ELECTRICITY';
    case Water = 'WATER';
    case Parking = 'PARKING';
    case Internet = 'INTERNET';
    case Cleaning = 'CLEANING';
    case Other = 'OTHER';
    case Discount = 'DISCOUNT';
    case Adjustment = 'ADJUSTMENT';
}
