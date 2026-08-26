<?php

namespace App\Http\Controllers;

use App\Http\Requests\VoidInvoiceRequest;
use App\Models\Invoice;
use App\Services\InvoiceService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\File;
use Illuminate\View\View;

class InvoiceController extends Controller
{
    public function show(Invoice $invoice): View
    {
        $invoice->load(['items', 'room.property', 'tenant', 'contract', 'billingCycle', 'billingDraft.items', 'publicTokens']);

        return view('invoices.show', compact('invoice'));
    }

    public function print(Invoice $invoice): View
    {
        $invoice->load(['items', 'room.property', 'tenant', 'contract', 'billingCycle']);

        return view('invoices.print', compact('invoice'));
    }

    public function pdf(Invoice $invoice): Response
    {
        $invoice->load(['items', 'room.property', 'tenant', 'contract', 'billingCycle']);
        File::ensureDirectoryExists(storage_path('fonts'));

        $pdf = Pdf::loadView('invoices.pdf', compact('invoice'))->setPaper('a4');

        return $pdf->download($invoice->invoice_number.'.pdf');
    }

    public function void(Invoice $invoice, VoidInvoiceRequest $request, InvoiceService $invoiceService): RedirectResponse
    {
        $invoiceService->void($invoice, $request->validated()['void_reason']);

        return redirect()->route('invoices.show', $invoice)->with('status', 'ยกเลิกใบแจ้งหนี้เรียบร้อย');
    }
}
