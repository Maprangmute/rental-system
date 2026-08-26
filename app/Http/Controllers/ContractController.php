<?php

namespace App\Http\Controllers;

use App\Enums\ContractStatus;
use App\Models\Contract;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ContractController extends Controller
{
    public function index(): View
    {
        return view('contracts.index', [
            'contracts' => Contract::query()->with(['room.property', 'tenant'])->latest('start_date')->paginate(20),
        ]);
    }

    public function show(Contract $contract): View
    {
        $contract->load(['room.property', 'tenant', 'occupants', 'deposit.transactions', 'invoices', 'moveOutSettlement']);

        return view('contracts.show', compact('contract'));
    }

    public function renew(Request $request, Contract $contract): RedirectResponse
    {
        $data = $request->validate([
            'expected_end_date' => ['nullable', 'date', 'after_or_equal:today'],
            'monthly_rate' => ['nullable', 'numeric', 'min:0'],
            'notes' => ['nullable', 'string'],
        ]);

        $contract->update([
            'expected_end_date' => $data['expected_end_date'] ?? $contract->expected_end_date,
            'monthly_rate' => $data['monthly_rate'] ?? $contract->monthly_rate,
            'status' => ContractStatus::Active,
            'notes' => trim(($contract->notes ? $contract->notes."\n" : '').($data['notes'] ?? '')),
        ]);

        return back()->with('status', 'ต่อสัญญาเรียบร้อย');
    }
}
