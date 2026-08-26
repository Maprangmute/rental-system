<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreManualPaymentRequest;
use App\Models\Invoice;
use App\Models\Payment;
use App\Services\PaymentService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class PaymentController extends Controller
{
    public function index(): View
    {
        return view('payments.index', [
            'payments' => Payment::query()->with(['tenant', 'contract.room', 'receipt'])->latest('payment_date')->paginate(20),
            'openInvoices' => Invoice::query()->with(['tenant', 'room'])->where('outstanding_amount', '>', 0)->orderBy('due_date')->get(),
        ]);
    }

    public function store(StoreManualPaymentRequest $request, PaymentService $paymentService): RedirectResponse
    {
        $data = $request->validated();
        $invoice = Invoice::query()->findOrFail($data['invoice_id']);

        $paymentService->createAndAllocate($invoice, $data + ['source' => 'MANUAL']);

        return redirect()->route('payments.index')->with('status', 'บันทึกการชำระเงินเรียบร้อย');
    }
}
