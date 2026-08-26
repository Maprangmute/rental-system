<?php

namespace App\Services;

use InvalidArgumentException;

class UtilityCalculationService
{
    /**
     * @return array{usage: string, amount: string}
     */
    public function calculate(string $previousReading, string $currentReading, string $rate, bool $meterReset = false): array
    {
        if (! $meterReset && bccomp($currentReading, $previousReading, 2) < 0) {
            throw new InvalidArgumentException('Current meter reading must be greater than or equal to previous reading.');
        }

        $usage = $meterReset ? $currentReading : bcsub($currentReading, $previousReading, 2);

        if (bccomp($usage, '0', 2) < 0) {
            throw new InvalidArgumentException('Meter usage cannot be negative.');
        }

        return [
            'usage' => $this->money($usage),
            'amount' => $this->money(bcmul($usage, $rate, 4)),
        ];
    }

    public function money(string $value): string
    {
        $negative = str_starts_with($value, '-');
        $value = ltrim($value, '-');

        [$whole, $decimal] = array_pad(explode('.', $value, 2), 2, '');
        $decimal = str_pad($decimal, 3, '0');

        $cents = (int) substr($decimal, 0, 2);
        $roundingDigit = (int) $decimal[2];

        if ($roundingDigit >= 5) {
            $cents++;
        }

        if ($cents === 100) {
            $whole = bcadd($whole === '' ? '0' : $whole, '1', 0);
            $cents = 0;
        }

        return ($negative ? '-' : '').($whole === '' ? '0' : $whole).'.'.str_pad((string) $cents, 2, '0', STR_PAD_LEFT);
    }
}
