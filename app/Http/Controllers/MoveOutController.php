<?php

namespace App\Http\Controllers;

use App\Models\Contract;
use App\Models\MoveOutSettlement;
use App\Services\MoveOutSettlementService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class MoveOutController extends Controller
{
    public function create(Contract $contract): View
    {
        $contract->load(['room', 'tenant', 'deposit.transactions', 'meterReadings', 'invoices']);

        return view('move-outs.create', compact('contract'));
    }

    public function store(Request $request, Contract $contract, MoveOutSettlementService $service): RedirectResponse
    {
        $data = $request->validate([
            'move_out_date' => ['required', 'date', 'after_or_equal:'.$contract->start_date->toDateString()],
            'final_electricity_current' => ['nullable', 'numeric', 'min:0'],
            'final_water_current' => ['nullable', 'numeric', 'min:0'],
            'damage_items' => ['nullable', 'array'],
            'damage_items.*.description' => ['nullable', 'string'],
            'damage_items.*.quantity' => ['nullable', 'numeric', 'min:0'],
            'damage_items.*.unit_price' => ['nullable', 'numeric', 'min:0'],
            'notes' => ['nullable', 'string'],
        ]);

        $settlement = $service->confirm($contract, $data);

        return redirect()->route('move-outs.show', $settlement)->with('status', 'ยืนยันย้ายออกและสรุปเงินประกันเรียบร้อย');
    }

    public function show(MoveOutSettlement $moveOutSettlement): View
    {
        $moveOutSettlement->load(['contract.damageItems', 'tenant', 'room']);

        return view('move-outs.show', compact('moveOutSettlement'));
    }

    public function cleaningComplete(MoveOutSettlement $moveOutSettlement, MoveOutSettlementService $service): RedirectResponse
    {
        $service->markCleaningComplete($moveOutSettlement);

        return redirect()->route('rooms.show', $moveOutSettlement->room)->with('status', 'ทำความสะอาดเสร็จ ห้องกลับเป็นว่างแล้ว');
    }
}
