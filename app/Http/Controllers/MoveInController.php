<?php

namespace App\Http\Controllers;

use App\Enums\DailyUtilityMode;
use App\Enums\OccupantRelationship;
use App\Enums\ProrateMethod;
use App\Enums\RentalType;
use App\Enums\RoomStatus;
use App\Models\Room;
use App\Models\Tenant;
use App\Services\MoveInService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class MoveInController extends Controller
{
    public function create(): View
    {
        return view('move-ins.create', [
            'rooms' => Room::query()
                ->with('property')
                ->where('status', RoomStatus::Vacant->value)
                ->orderBy('room_number')
                ->get(),
            'tenants' => Tenant::query()->orderBy('first_name')->get(),
            'rentalTypes' => RentalType::cases(),
            'dailyUtilityModes' => DailyUtilityMode::cases(),
            'prorateMethods' => ProrateMethod::cases(),
            'relationships' => OccupantRelationship::cases(),
        ]);
    }

    public function store(Request $request, MoveInService $moveInService): RedirectResponse
    {
        $requiresUtilityMeter = $request->input('rental_type') === RentalType::Monthly->value
            || $request->input('daily_utility_mode') === DailyUtilityMode::DailyPlusUtilities->value;

        $data = $request->validate([
            'room_id' => ['required', 'exists:rooms,id'],
            'tenant_id' => ['nullable', 'exists:tenants,id'],
            'tenant.prefix' => ['nullable', 'string', 'max:30'],
            'tenant.first_name' => ['required_without:tenant_id', 'nullable', 'string', 'max:120'],
            'tenant.last_name' => ['required_without:tenant_id', 'nullable', 'string', 'max:120'],
            'tenant.nickname' => ['nullable', 'string', 'max:80'],
            'tenant.phone' => ['required_without:tenant_id', 'nullable', 'string', 'max:40'],
            'tenant.email' => ['nullable', 'email', 'max:160'],
            'tenant.citizen_id' => ['nullable', 'string', 'max:30'],
            'tenant.passport' => ['nullable', 'string', 'max:30'],
            'tenant.address' => ['nullable', 'string'],
            'tenant.emergency_contact' => ['nullable', 'string'],
            'tenant.notes' => ['nullable', 'string'],
            'has_occupants' => ['nullable', 'boolean'],
            'occupant_count' => ['nullable', 'integer', 'min:1', 'max:6'],
            'occupants' => ['nullable', 'array'],
            'occupants.*.name' => ['nullable', 'string', 'max:160'],
            'occupants.*.relationship' => ['nullable', Rule::enum(OccupantRelationship::class)],
            'occupants.*.notes' => ['nullable', 'string'],
            'rental_type' => ['required', Rule::enum(RentalType::class)],
            'start_date' => ['required', 'date'],
            'expected_end_date' => ['required_if:rental_type,DAILY', 'nullable', 'date', 'after_or_equal:start_date'],
            'monthly_rate' => ['required_if:rental_type,MONTHLY', 'nullable', 'numeric', 'min:0'],
            'daily_rate' => ['required_if:rental_type,DAILY', 'nullable', 'numeric', 'min:0'],
            'daily_utility_mode' => ['required_if:rental_type,DAILY', 'nullable', Rule::enum(DailyUtilityMode::class)],
            'deposit_required' => ['required', 'numeric', 'min:0'],
            'deposit_received' => ['nullable', 'numeric', 'min:0'],
            'deposit_received_date' => ['nullable', 'date'],
            'deposit_reference' => ['nullable', 'string', 'max:120'],
            'electricity_rate' => [Rule::requiredIf($requiresUtilityMeter), 'nullable', 'numeric', 'min:0'],
            'water_rate' => [Rule::requiredIf($requiresUtilityMeter), 'nullable', 'numeric', 'min:0'],
            'due_day' => ['nullable', 'integer', 'min:1', 'max:31'],
            'grace_period_days' => ['nullable', 'integer', 'min:0', 'max:31'],
            'prorate_method' => ['nullable', Rule::enum(ProrateMethod::class)],
            'initial_electricity_reading' => [Rule::requiredIf($requiresUtilityMeter), 'nullable', 'numeric', 'min:0'],
            'initial_water_reading' => [Rule::requiredIf($requiresUtilityMeter), 'nullable', 'numeric', 'min:0'],
            'contract_notes' => ['nullable', 'string'],
        ]);

        $contract = $moveInService->moveIn($data);

        return redirect()
            ->route('rooms.show', $contract->room)
            ->with('status', "ย้ายเข้าเรียบร้อย: {$contract->contract_number}");
    }
}
