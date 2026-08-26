<?php

namespace App\Http\Controllers;

use App\Enums\MaintenanceStatus;
use App\Models\MaintenanceRequest;
use App\Models\Room;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class MaintenanceRequestController extends Controller
{
    public function index(): View
    {
        return view('maintenance.index', [
            'requests' => MaintenanceRequest::query()->with(['room', 'contract.tenant'])->latest('reported_date')->paginate(20),
            'rooms' => Room::query()->orderBy('room_number')->get(),
            'statuses' => MaintenanceStatus::cases(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'room_id' => ['required', 'exists:rooms,id'],
            'category' => ['required', 'string', 'max:120'],
            'description' => ['required', 'string'],
            'reported_date' => ['required', 'date'],
            'estimated_cost' => ['nullable', 'numeric', 'min:0'],
            'notes' => ['nullable', 'string'],
        ]);

        $room = Room::query()->with('activeContract')->findOrFail($data['room_id']);

        MaintenanceRequest::query()->create($data + [
            'contract_id' => $room->activeContract?->id,
            'status' => MaintenanceStatus::Open,
            'created_by' => auth()->id(),
        ]);

        return back()->with('status', 'สร้างงานซ่อมเรียบร้อย');
    }

    public function update(Request $request, MaintenanceRequest $maintenanceRequest): RedirectResponse
    {
        $data = $request->validate([
            'status' => ['required', 'string'],
            'actual_cost' => ['nullable', 'numeric', 'min:0'],
            'notes' => ['nullable', 'string'],
        ]);

        $maintenanceRequest->update($data);

        return back()->with('status', 'อัปเดตงานซ่อมเรียบร้อย');
    }
}
