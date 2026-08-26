<?php

namespace App\Http\Controllers;

use App\Models\Contract;
use App\Models\Invoice;
use App\Models\Receipt;
use App\Models\Room;
use App\Models\Tenant;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SearchController extends Controller
{
    public function __invoke(Request $request): View
    {
        $query = trim((string) $request->input('q'));

        return view('search.index', [
            'q' => $query,
            'rooms' => $query ? Room::query()->where('room_number', 'like', "%{$query}%")->limit(10)->get() : collect(),
            'tenants' => $query ? Tenant::query()->where('first_name', 'like', "%{$query}%")->orWhere('last_name', 'like', "%{$query}%")->orWhere('phone', 'like', "%{$query}%")->limit(10)->get() : collect(),
            'contracts' => $query ? Contract::query()->with('room')->where('contract_number', 'like', "%{$query}%")->limit(10)->get() : collect(),
            'invoices' => $query ? Invoice::query()->with('room')->where('invoice_number', 'like', "%{$query}%")->limit(10)->get() : collect(),
            'receipts' => $query ? Receipt::query()->where('receipt_number', 'like', "%{$query}%")->limit(10)->get() : collect(),
        ]);
    }
}
