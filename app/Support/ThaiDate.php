<?php

namespace App\Support;

use Carbon\CarbonInterface;
use DateTimeInterface;

class ThaiDate
{
    public static function date(CarbonInterface|DateTimeInterface|string|null $date): string
    {
        if (! $date) {
            return '-';
        }

        if (is_string($date)) {
            $date = date_create($date);
        }

        if (! $date instanceof DateTimeInterface) {
            return '-';
        }

        return $date->format('d/m/').((int) $date->format('Y') + 543);
    }

    public static function dateTime(CarbonInterface|DateTimeInterface|string|null $date): string
    {
        if (! $date) {
            return '-';
        }

        if (is_string($date)) {
            $date = date_create($date);
        }

        if (! $date instanceof DateTimeInterface) {
            return '-';
        }

        return self::date($date).' '.$date->format('H:i');
    }
}
