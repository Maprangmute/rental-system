<?php

namespace App\Http\Controllers;

use App\Enums\BillingCycleStatus;
use App\Http\Requests\StoreBillingCycleRequest;
use App\Models\BillingCycle;
use App\Models\Property;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class BillingCycleController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(): View
    {
        return view('billing.cycles.index', [
            'cycles' => BillingCycle::query()->with('property')->latest('period_start')->paginate(20),
        ]);
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create(): View
    {
        return view('billing.cycles.create', [
            'properties' => Property::query()->orderBy('name')->get(),
        ]);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(StoreBillingCycleRequest $request): RedirectResponse
    {
        $cycle = BillingCycle::query()->create($request->validated() + [
            'status' => BillingCycleStatus::Draft,
            'created_by' => auth()->id(),
        ]);

        return redirect()->route('billing.review.show', $cycle)->with('status', 'สร้างรอบบิลเรียบร้อย');
    }

    /**
     * Display the specified resource.
     */
    public function show(BillingCycle $billingCycle): RedirectResponse
    {
        return redirect()->route('billing.review.show', $billingCycle);
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(string $id)
    {
        //
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, string $id)
    {
        //
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        //
    }
}
