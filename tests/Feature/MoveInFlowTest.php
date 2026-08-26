<?php

namespace Tests\Feature;

use App\Enums\ContractStatus;
use App\Enums\RoomStatus;
use App\Models\Contract;
use App\Models\Property;
use App\Models\Room;
use App\Models\Tenant;
use App\Services\MoveInService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class MoveInFlowTest extends TestCase
{
    use RefreshDatabase;

    public function test_owner_can_complete_move_in_flow_with_deposit_and_initial_meters(): void
    {
        $property = Property::query()->create(['name' => 'Main Property']);
        $room = Room::query()->create([
            'property_id' => $property->id,
            'room_number' => '101',
            'room_type' => 'STANDARD',
            'default_monthly_rate' => '4500.00',
            'default_daily_rate' => '500.00',
            'default_deposit' => '8000.00',
            'default_electricity_rate' => '8.00',
            'default_water_rate' => '18.00',
            'status' => RoomStatus::Vacant,
        ]);

        $response = $this->post(route('move-ins.store'), [
            'room_id' => $room->id,
            'tenant' => [
                'first_name' => 'Somchai',
                'last_name' => 'Jaidee',
                'phone' => '0812345678',
            ],
            'occupants' => [
                ['name' => 'Suda', 'relationship' => 'SPOUSE'],
            ],
            'rental_type' => 'MONTHLY',
            'start_date' => '2026-09-01',
            'monthly_rate' => '4500.00',
            'daily_rate' => '500.00',
            'deposit_required' => '8000.00',
            'deposit_received' => '8000.00',
            'deposit_received_date' => '2026-09-01',
            'electricity_rate' => '8.00',
            'water_rate' => '18.00',
            'due_day' => 5,
            'grace_period_days' => 3,
            'prorate_method' => 'FIXED_30',
            'initial_electricity_reading' => '1500.00',
            'initial_water_reading' => '220.00',
        ]);

        $contract = Contract::query()->firstOrFail();

        $response->assertRedirect(route('rooms.show', $room));
        $this->assertSame('CTR-2026-000001', $contract->contract_number);
        $this->assertSame(ContractStatus::Active, $contract->status);
        $this->assertNull($contract->expected_end_date);
        $this->assertSame('4500.00', $contract->monthly_rate);
        $this->assertNull($contract->daily_rate);
        $this->assertSame(RoomStatus::Occupied, $room->refresh()->status);
        $this->assertDatabaseHas('tenants', ['phone' => '0812345678']);
        $this->assertDatabaseHas('occupants', ['contract_id' => $contract->id, 'relationship' => 'SPOUSE']);
        $this->assertDatabaseHas('deposits', [
            'contract_id' => $contract->id,
            'required_amount' => '8000.00',
            'status' => 'HELD',
        ]);
        $this->assertDatabaseHas('deposit_transactions', [
            'type' => 'RECEIVED',
            'amount' => '8000.00',
        ]);
        $this->assertDatabaseHas('meter_readings', [
            'contract_id' => $contract->id,
            'meter_type' => 'ELECTRICITY',
            'previous_reading' => '1500.00',
            'current_reading' => '1500.00',
            'is_initial' => true,
        ]);
        $this->assertDatabaseHas('meter_readings', [
            'contract_id' => $contract->id,
            'meter_type' => 'WATER',
            'previous_reading' => '220.00',
            'current_reading' => '220.00',
            'is_initial' => true,
        ]);
    }

    public function test_daily_fixed_package_requires_checkout_date_but_not_meter_fields(): void
    {
        $property = Property::query()->create(['name' => 'Daily Property']);
        $room = Room::query()->create([
            'property_id' => $property->id,
            'room_number' => 'D01',
            'room_type' => 'DAILY',
            'default_monthly_rate' => '0.00',
            'default_daily_rate' => '700.00',
            'default_deposit' => '1000.00',
            'default_electricity_rate' => '8.00',
            'default_water_rate' => '18.00',
            'status' => RoomStatus::Vacant,
        ]);

        $response = $this->post(route('move-ins.store'), [
            'room_id' => $room->id,
            'tenant' => [
                'first_name' => 'Niran',
                'last_name' => 'Dee',
                'phone' => '0822222222',
            ],
            'has_occupants' => '0',
            'rental_type' => 'DAILY',
            'start_date' => '2026-09-01',
            'expected_end_date' => '2026-09-03',
            'daily_rate' => '700.00',
            'daily_utility_mode' => 'FIXED_PACKAGE',
            'deposit_required' => '1000.00',
            'deposit_received' => '1000.00',
            'deposit_received_date' => '2026-09-01',
        ]);

        $contract = Contract::query()->firstOrFail();

        $response->assertRedirect(route('rooms.show', $room));
        $this->assertNull($contract->monthly_rate);
        $this->assertSame('700.00', $contract->daily_rate);
        $this->assertSame('FIXED_PACKAGE', $contract->daily_utility_mode->value);
        $this->assertSame('2026-09-03', $contract->expected_end_date->toDateString());
        $this->assertSame('0.00', $contract->electricity_rate);
        $this->assertSame('0.00', $contract->water_rate);
        $this->assertDatabaseMissing('meter_readings', ['contract_id' => $contract->id]);
    }

    public function test_contract_keeps_rate_snapshot_when_room_defaults_change(): void
    {
        $property = Property::query()->create(['name' => 'Main Property']);
        $tenant = Tenant::query()->create(['first_name' => 'Mali', 'last_name' => 'Dee', 'phone' => '0899999999']);
        $room = Room::query()->create([
            'property_id' => $property->id,
            'room_number' => '102',
            'room_type' => 'STANDARD',
            'default_monthly_rate' => '4500.00',
            'default_daily_rate' => '500.00',
            'default_deposit' => '8000.00',
            'default_electricity_rate' => '8.00',
            'default_water_rate' => '18.00',
            'status' => RoomStatus::Vacant,
        ]);

        $contract = app(MoveInService::class)->moveIn([
            'room_id' => $room->id,
            'tenant_id' => $tenant->id,
            'rental_type' => 'MONTHLY',
            'start_date' => '2026-09-01',
            'deposit_required' => '8000.00',
            'deposit_received' => '0.00',
            'electricity_rate' => '8.00',
            'water_rate' => '18.00',
            'due_day' => 5,
            'grace_period_days' => 3,
            'prorate_method' => 'FIXED_30',
            'initial_electricity_reading' => '1500.00',
            'initial_water_reading' => '220.00',
        ]);

        $room->update(['default_electricity_rate' => '9.00', 'default_monthly_rate' => '4900.00']);

        $this->assertSame('4500.00', $contract->refresh()->monthly_rate);
        $this->assertSame('8.00', $contract->electricity_rate);
    }

    public function test_room_cannot_have_overlapping_active_contract_by_default(): void
    {
        $this->expectException(ValidationException::class);

        $property = Property::query()->create(['name' => 'Main Property']);
        $tenant = Tenant::query()->create(['first_name' => 'A', 'last_name' => 'B', 'phone' => '0800000000']);
        $room = Room::query()->create([
            'property_id' => $property->id,
            'room_number' => '103',
            'room_type' => 'STANDARD',
            'default_monthly_rate' => '4500.00',
            'default_daily_rate' => '500.00',
            'default_deposit' => '8000.00',
            'default_electricity_rate' => '8.00',
            'default_water_rate' => '18.00',
            'status' => RoomStatus::Vacant,
        ]);

        $payload = [
            'room_id' => $room->id,
            'tenant_id' => $tenant->id,
            'rental_type' => 'MONTHLY',
            'start_date' => '2026-09-01',
            'deposit_required' => '8000.00',
            'deposit_received' => '0.00',
            'electricity_rate' => '8.00',
            'water_rate' => '18.00',
            'due_day' => 5,
            'prorate_method' => 'FIXED_30',
            'initial_electricity_reading' => '1500.00',
            'initial_water_reading' => '220.00',
        ];

        app(MoveInService::class)->moveIn($payload);
        $room->refresh()->update(['status' => RoomStatus::Vacant]);
        app(MoveInService::class)->moveIn($payload);
    }
}
