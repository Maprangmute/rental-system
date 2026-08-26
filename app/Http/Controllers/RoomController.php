<?php

namespace App\Http\Controllers;

use App\Enums\RoomStatus;
use App\Models\Property;
use App\Models\Room;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class RoomController extends Controller
{
    public function index(): View
    {
        $rooms = Room::query()
            ->with(['property', 'activeContract.tenant'])
            ->orderBy('room_number')
            ->paginate(20);

        return view('rooms.index', compact('rooms'));
    }

    public function create(): View
    {
        return view('rooms.create', [
            'properties' => Property::query()->orderBy('name')->get(),
            'statuses' => RoomStatus::cases(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $room = Room::query()->create($this->validateRoom($request));

        return redirect()->route('rooms.show', $room)->with('status', 'เพิ่มห้องเรียบร้อย');
    }

    public function show(Room $room): View
    {
        $room->load([
            'property',
            'building',
            'floor',
            'activeContract.tenant',
            'activeContract.deposit.transactions',
            'meterReadings' => fn ($query) => $query->latest('reading_date')->limit(6),
            'latestBillingDraft.billingCycle',
            'latestInvoice',
        ]);

        return view('rooms.show', compact('room'));
    }

    public function edit(Room $room): View
    {
        return view('rooms.edit', [
            'room' => $room,
            'properties' => Property::query()->orderBy('name')->get(),
            'statuses' => RoomStatus::cases(),
        ]);
    }

    public function update(Request $request, Room $room): RedirectResponse
    {
        $room->update($this->validateRoom($request, $room));

        return redirect()->route('rooms.show', $room)->with('status', 'แก้ไขห้องเรียบร้อย');
    }

    public function destroy(Room $room): RedirectResponse
    {
        $room->delete();

        return redirect()->route('rooms.index')->with('status', 'เก็บห้องเข้าคลังเรียบร้อย');
    }

    /**
     * @return array<string, mixed>
     */
    private function validateRoom(Request $request, ?Room $room = null): array
    {
        $data = $request->validate([
            'property_id' => [$room ? 'required' : 'nullable', 'exists:properties,id'],
            'property_name' => [$room ? 'prohibited' : 'required_without:property_id', 'nullable', 'string', 'max:160'],
            'room_number' => [
                'required',
                'string',
                'max:50',
                Rule::unique('rooms')->where('property_id', $request->input('property_id'))->ignore($room),
            ],
            'room_type' => ['required', 'string', 'max:80'],
            'description' => ['nullable', 'string'],
            'default_monthly_rate' => ['required', 'numeric', 'min:0'],
            'default_daily_rate' => ['required', 'numeric', 'min:0'],
            'default_deposit' => ['required', 'numeric', 'min:0'],
            'default_electricity_rate' => ['required', 'numeric', 'min:0'],
            'default_water_rate' => ['required', 'numeric', 'min:0'],
            'status' => ['required', Rule::enum(RoomStatus::class)],
            'active' => ['nullable', 'boolean'],
            'notes' => ['nullable', 'string'],
        ]);

        if (empty($data['property_id'])) {
            $property = Property::query()->create([
                'name' => $data['property_name'],
                'active' => true,
            ]);

            $data['property_id'] = $property->id;
        }

        unset($data['property_name']);

        $data['active'] = $request->boolean('active', true);

        return $data;
    }
}
