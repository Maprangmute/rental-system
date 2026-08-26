<?php

namespace App\Services;

use App\Enums\ContractStatus;
use App\Enums\DailyUtilityMode;
use App\Enums\DepositStatus;
use App\Enums\MeterType;
use App\Enums\OccupantStatus;
use App\Enums\ProrateMethod;
use App\Enums\RoomStatus;
use App\Models\Contract;
use App\Models\Meter;
use App\Models\Room;
use App\Models\Tenant;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class MoveInService
{
    public function __construct(
        private readonly NumberSequenceService $numberSequence,
        private readonly DepositService $depositService,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function moveIn(array $data): Contract
    {
        return DB::transaction(function () use ($data): Contract {
            /** @var Room $room */
            $room = Room::query()->lockForUpdate()->findOrFail($data['room_id']);

            if ($room->contracts()->where('status', ContractStatus::Active->value)->exists()) {
                throw ValidationException::withMessages([
                    'room_id' => 'This room already has an active contract.',
                ]);
            }

            if ($room->status !== RoomStatus::Vacant) {
                throw ValidationException::withMessages([
                    'room_id' => 'Only vacant rooms can start a move-in flow.',
                ]);
            }

            $tenant = $this->resolveTenant($data);

            $usesUtilityMeter = $data['rental_type'] === 'MONTHLY'
                || ($data['daily_utility_mode'] ?? null) === DailyUtilityMode::DailyPlusUtilities->value;

            $contract = Contract::query()->create([
                'contract_number' => $this->numberSequence->next('CTR'),
                'room_id' => $room->id,
                'tenant_id' => $tenant->id,
                'rental_type' => $data['rental_type'],
                'start_date' => $data['start_date'],
                'expected_end_date' => $data['rental_type'] === 'DAILY' ? ($data['expected_end_date'] ?? null) : null,
                'monthly_rate' => $data['rental_type'] === 'MONTHLY' ? ($data['monthly_rate'] ?? $room->default_monthly_rate) : null,
                'daily_rate' => $data['rental_type'] === 'DAILY' ? ($data['daily_rate'] ?? $room->default_daily_rate) : null,
                'daily_utility_mode' => $data['rental_type'] === 'DAILY' ? ($data['daily_utility_mode'] ?? DailyUtilityMode::FixedPackage->value) : null,
                'deposit_required' => $data['deposit_required'] ?? $room->default_deposit,
                'electricity_rate' => $usesUtilityMeter ? ($data['electricity_rate'] ?? $room->default_electricity_rate) : '0.00',
                'water_rate' => $usesUtilityMeter ? ($data['water_rate'] ?? $room->default_water_rate) : '0.00',
                'due_day' => $data['due_day'] ?? 1,
                'grace_period_days' => $data['grace_period_days'] ?? 0,
                'prorate_method' => $data['prorate_method'] ?? ProrateMethod::Fixed30->value,
                'status' => ContractStatus::Active,
                'notes' => $data['contract_notes'] ?? null,
            ]);

            $shouldCreateOccupants = filter_var($data['has_occupants'] ?? false, FILTER_VALIDATE_BOOLEAN) || ! empty($data['occupants']);
            $occupantLimit = (int) ($data['occupant_count'] ?? count($data['occupants'] ?? []));

            foreach (array_slice($data['occupants'] ?? [], 0, $occupantLimit) as $index => $occupant) {
                if (! $shouldCreateOccupants || blank($occupant['relationship'] ?? null)) {
                    continue;
                }

                $contract->occupants()->create([
                    'name' => $occupant['name'] ?? 'ผู้อาศัยร่วมคนที่ '.($index + 1),
                    'relationship' => $occupant['relationship'] ?? 'OTHER',
                    'status' => OccupantStatus::Active,
                    'notes' => $occupant['notes'] ?? null,
                ]);
            }

            $deposit = $contract->deposit()->create([
                'tenant_id' => $tenant->id,
                'room_id' => $room->id,
                'required_amount' => $contract->deposit_required,
                'status' => DepositStatus::Pending,
            ]);

            $this->depositService->receive(
                $deposit,
                (string) ($data['deposit_received'] ?? '0'),
                $data['deposit_received_date'] ?? $data['start_date'],
                $data['deposit_reference'] ?? null,
                'Move-in deposit received'
            );

            if ($usesUtilityMeter) {
                $this->createInitialReading($room, $contract, MeterType::Electricity, (string) $data['initial_electricity_reading']);
                $this->createInitialReading($room, $contract, MeterType::Water, (string) $data['initial_water_reading']);
            }

            $room->update(['status' => RoomStatus::Occupied]);

            return $contract->load(['room.property', 'tenant', 'deposit.transactions', 'meterReadings']);
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function resolveTenant(array $data): Tenant
    {
        if (! empty($data['tenant_id'])) {
            return Tenant::query()->findOrFail($data['tenant_id']);
        }

        return Tenant::query()->create($data['tenant']);
    }

    private function createInitialReading(Room $room, Contract $contract, MeterType $type, string $reading): void
    {
        $meter = Meter::query()->firstOrCreate([
            'room_id' => $room->id,
            'meter_type' => $type->value,
        ]);

        $contract->meterReadings()->create([
            'room_id' => $room->id,
            'meter_id' => $meter->id,
            'meter_type' => $type,
            'reading_date' => $contract->start_date,
            'previous_reading' => $reading,
            'current_reading' => $reading,
            'usage' => '0.00',
            'rate' => $type === MeterType::Electricity ? $contract->electricity_rate : $contract->water_rate,
            'amount' => '0.00',
            'is_initial' => true,
        ]);
    }
}
