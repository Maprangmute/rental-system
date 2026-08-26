<?php

namespace App\Services;

use App\Enums\MeterAnomalyType;
use App\Models\Contract;

class MeterAnomalyService
{
    /**
     * @return array{status: string, message: string|null, blocking: bool}
     */
    public function check(Contract $contract, string $meterType, string $previous, string $current, string $usage, bool $meterReset = false): array
    {
        if (! $meterReset && bccomp($current, $previous, 2) < 0) {
            return [
                'status' => MeterAnomalyType::InvalidNegative->value,
                'message' => 'Current reading is lower than previous reading.',
                'blocking' => true,
            ];
        }

        if (bccomp($usage, '0', 2) === 0) {
            return [
                'status' => MeterAnomalyType::ZeroUsage->value,
                'message' => 'Usage is zero. Review if this is expected.',
                'blocking' => false,
            ];
        }

        $average = $this->historicalAverage($contract, $meterType);

        if ($average !== null && bccomp($usage, bcmul($average, '5', 2), 2) > 0) {
            return [
                'status' => MeterAnomalyType::ExtremeJump->value,
                'message' => "Usage is more than 5x the historical average ({$average}).",
                'blocking' => false,
            ];
        }

        if ($average !== null && bccomp($usage, bcmul($average, '2', 2), 2) > 0) {
            return [
                'status' => MeterAnomalyType::HighUsage->value,
                'message' => "Usage is more than 2x the historical average ({$average}).",
                'blocking' => false,
            ];
        }

        return [
            'status' => MeterAnomalyType::Normal->value,
            'message' => null,
            'blocking' => false,
        ];
    }

    private function historicalAverage(Contract $contract, string $meterType): ?string
    {
        $readings = $contract->meterReadings()
            ->where('meter_type', $meterType)
            ->where('is_initial', false)
            ->latest('reading_date')
            ->limit(3)
            ->pluck('usage');

        if ($readings->count() < 3) {
            return null;
        }

        $total = '0.00';
        foreach ($readings as $usage) {
            $total = bcadd($total, (string) $usage, 2);
        }

        return bcdiv($total, (string) $readings->count(), 2);
    }
}
