<?php

namespace App\Http\Controllers;

use App\Enums\BillingDraftStatus;
use App\Enums\ContractStatus;
use App\Enums\InvoiceStatus;
use App\Enums\RoomStatus;
use App\Models\BillingDraft;
use App\Models\Contract;
use App\Models\Invoice;
use App\Models\Room;
use App\Models\Tenant;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(): View
    {
        return view('dashboard.index', [
            'totalRooms' => Room::query()->count(),
            'occupiedRooms' => Room::query()->where('status', RoomStatus::Occupied->value)->count(),
            'vacantRooms' => Room::query()->where('status', RoomStatus::Vacant->value)->count(),
            'maintenanceRooms' => Room::query()->where('status', RoomStatus::Maintenance->value)->count(),
            'activeContracts' => Contract::query()->where('status', ContractStatus::Active->value)->count(),
            'tenantCount' => Tenant::query()->count(),
            'roomsWaitingMoveIn' => Room::query()->where('status', RoomStatus::Vacant->value)->count(),
            'waitingMeter' => Contract::query()->where('status', ContractStatus::Active->value)->count(),
            'billingNeedsReview' => BillingDraft::query()->where('status', BillingDraftStatus::NeedsReview->value)->count(),
            'billingReady' => BillingDraft::query()->where('status', BillingDraftStatus::Ready->value)->count(),
            'invoicesIssued' => Invoice::query()->where('status', InvoiceStatus::Issued->value)->count(),
        ]);
    }
}
