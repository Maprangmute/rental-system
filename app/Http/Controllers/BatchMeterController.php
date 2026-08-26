<?php

namespace App\Http\Controllers;

use App\Enums\BillingCycleStatus;
use App\Enums\ContractStatus;
use App\Enums\MeterType;
use App\Enums\RentalType;
use App\Http\Requests\StoreBatchMeterReadingRequest;
use App\Models\BillingCycle;
use App\Models\Contract;
use App\Models\Property;
use App\Services\MeterReadingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class BatchMeterController extends Controller
{
    public function index(Request $request, MeterReadingService $meterReadingService): View
    {
        $cycle = BillingCycle::query()
            ->with('property')
            ->when($request->input('billing_cycle_id'), fn ($query, $id) => $query->whereKey($id))
            ->latest('period_start')
            ->first();

        $contracts = collect();
        $previous = [];

        if ($cycle) {
            $contracts = Contract::query()
                ->with(['room.property', 'room.building', 'room.floor', 'tenant', 'meterReadings'])
                ->where('status', ContractStatus::Active->value)
                ->where('rental_type', RentalType::Monthly->value)
                ->whereHas('room', function ($query) use ($cycle, $request): void {
                    $query->where('property_id', $cycle->property_id)
                        ->when($request->input('room_id'), fn ($q, $roomId) => $q->whereKey($roomId))
                        ->when($request->input('building_id'), fn ($q, $buildingId) => $q->where('building_id', $buildingId))
                        ->when($request->input('floor_id'), fn ($q, $floorId) => $q->where('floor_id', $floorId));
                })
                ->orderBy('room_id')
                ->get();

            foreach ($contracts as $contract) {
                $previous[$contract->id] = [
                    'electricity' => $meterReadingService->previousReading($contract, MeterType::Electricity),
                    'water' => $meterReadingService->previousReading($contract, MeterType::Water),
                ];
            }
        }

        return view('meters.batch', [
            'cycles' => BillingCycle::query()->with('property')->latest('period_start')->get(),
            'properties' => Property::query()->orderBy('name')->get(),
            'cycle' => $cycle,
            'contracts' => $contracts,
            'previous' => $previous,
        ]);
    }

    public function store(StoreBatchMeterReadingRequest $request, MeterReadingService $meterReadingService): RedirectResponse
    {
        $validated = $request->validated();
        $cycle = BillingCycle::query()->findOrFail($validated['billing_cycle_id']);
        $messages = [];
        $errors = [];

        DB::transaction(fn () => $cycle->update(['status' => BillingCycleStatus::MeterEntry]));

        foreach ($validated['readings'] as $row) {
            $contract = Contract::query()->with('room')->findOrFail($row['contract_id']);

            foreach ([MeterType::Electricity->value => MeterType::Electricity, MeterType::Water->value => MeterType::Water] as $key => $type) {
                if (blank($row[strtolower($key)]['current_reading'] ?? null)) {
                    continue;
                }

                try {
                    $payload = $row[strtolower($key)];
                    $photo = $request->file("readings.{$contract->id}.".strtolower($key).'.meter_photo');
                    if ($photo) {
                        $payload['meter_photo_path'] = $photo->store('meter-photos', 'local');
                    }

                    $meterReadingService->record($contract, $cycle, $type, $payload);
                    $meterLabel = $type === MeterType::Electricity ? 'ไฟ' : 'น้ำ';
                    $messages[] = "บันทึกมิเตอร์{$meterLabel} ห้อง {$contract->room->room_number} แล้ว";
                } catch (ValidationException $exception) {
                    $meterLabel = $type === MeterType::Electricity ? 'ไฟ' : 'น้ำ';
                    $errors[] = "ห้อง {$contract->room->room_number} มิเตอร์{$meterLabel}: ".collect($exception->errors())->flatten()->implode(' ');
                }
            }
        }

        return back()
            ->with('status', empty($messages) ? 'ยังไม่มีรายการมิเตอร์ที่บันทึก' : implode(' ', $messages))
            ->with('batch_errors', $errors);
    }
}
