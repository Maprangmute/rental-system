<?php

namespace App\Services;

use App\Enums\MeterType;
use App\Models\BillingCycle;
use App\Models\Contract;
use App\Models\Meter;
use App\Models\MeterReading;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class MeterReadingService
{
    public function __construct(
        private readonly UtilityCalculationService $utilityCalculation,
        private readonly MeterAnomalyService $anomalyService,
        private readonly AuditLogService $auditLog,
    ) {}

    public function previousReading(Contract $contract, MeterType $type): ?MeterReading
    {
        return $contract->meterReadings()
            ->where('meter_type', $type->value)
            ->orderByDesc('reading_date')
            ->orderByDesc('id')
            ->first();
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function record(Contract $contract, BillingCycle $cycle, MeterType $type, array $data): MeterReading
    {
        return DB::transaction(function () use ($contract, $cycle, $type, $data): MeterReading {
            $previous = $this->previousReading($contract, $type);

            if (! $previous) {
                throw ValidationException::withMessages([
                    "{$type->value}.current_reading" => "Missing initial {$type->value} meter reading.",
                ]);
            }

            $current = (string) $data['current_reading'];
            $meterReset = (bool) ($data['meter_reset'] ?? false);

            if ($meterReset && blank($data['reset_reason'] ?? null)) {
                throw ValidationException::withMessages([
                    "{$type->value}.reset_reason" => 'Reset reason is required when meter reset is checked.',
                ]);
            }

            if (! $meterReset && bccomp($current, $previous->current_reading, 2) < 0) {
                throw ValidationException::withMessages([
                    "{$type->value}.current_reading" => 'Current reading must be greater than or equal to previous reading.',
                ]);
            }

            $rate = $type === MeterType::Electricity ? $contract->electricity_rate : $contract->water_rate;
            $calculated = $this->utilityCalculation->calculate($previous->current_reading, $current, $rate, $meterReset);
            $anomaly = $this->anomalyService->check($contract, $type->value, $previous->current_reading, $current, $calculated['usage'], $meterReset);

            if ($anomaly['blocking']) {
                throw ValidationException::withMessages([
                    "{$type->value}.current_reading" => $anomaly['message'],
                ]);
            }

            $meter = Meter::query()->firstOrCreate([
                'room_id' => $contract->room_id,
                'meter_type' => $type->value,
            ]);

            $reading = MeterReading::query()->updateOrCreate(
                [
                    'room_id' => $contract->room_id,
                    'meter_type' => $type->value,
                    'billing_cycle_id' => $cycle->id,
                ],
                [
                    'contract_id' => $contract->id,
                    'meter_id' => $meter->id,
                    'reading_date' => $data['reading_date'] ?? $cycle->period_end,
                    'previous_reading' => $previous->current_reading,
                    'current_reading' => $current,
                    'usage' => $calculated['usage'],
                    'rate' => $rate,
                    'amount' => $calculated['amount'],
                    'calculated_amount' => $calculated['amount'],
                    'meter_photo_path' => $data['meter_photo_path'] ?? null,
                    'meter_reset' => $meterReset,
                    'reset_reason' => $data['reset_reason'] ?? null,
                    'new_meter_serial' => $data['new_meter_serial'] ?? null,
                    'anomaly_status' => $anomaly['status'],
                    'anomaly_message' => $anomaly['message'],
                    'is_initial' => false,
                    'recorded_by' => auth()->id(),
                ]
            );

            if (! empty($data['new_meter_serial'])) {
                $meter->update(['serial_number' => $data['new_meter_serial']]);
            }

            $this->auditLog->log($reading->wasRecentlyCreated ? 'meter_reading_created' : 'meter_reading_updated', $reading, null, $reading->toArray());

            return $reading;
        });
    }
}
