<?php

namespace App\Http\Controllers;

use App\Models\Deposit;
use App\Models\Invoice;
use App\Models\MeterReading;
use App\Models\Payment;
use App\Models\Room;
use App\Services\DepositService;
use Illuminate\View\View;

class ReportController extends Controller
{
    public function index(): View
    {
        return view('reports.index', [
            'expectedRevenue' => Invoice::query()->sum('total'),
            'collectedRevenue' => Payment::query()->sum('amount'),
            'outstanding' => Invoice::query()->sum('outstanding_amount'),
            'depositHeld' => Deposit::query()->with('transactions')->get()->sum(fn (Deposit $deposit) => (float) app(DepositService::class)->remaining($deposit)),
            'rooms' => Room::query()->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status'),
            'utility' => MeterReading::query()->selectRaw('meter_type, sum(usage) as usage, sum(amount) as amount')->groupBy('meter_type')->get(),
        ]);
    }
}
