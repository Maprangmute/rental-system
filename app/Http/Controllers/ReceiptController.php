<?php

namespace App\Http\Controllers;

use App\Models\Receipt;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\File;
use Illuminate\View\View;

class ReceiptController extends Controller
{
    public function show(Receipt $receipt): View
    {
        $receipt->load(['payment.allocations.invoice', 'tenant', 'contract.room', 'room.property']);

        return view('receipts.show', compact('receipt'));
    }

    public function pdf(Receipt $receipt): Response
    {
        $receipt->load(['payment.allocations.invoice', 'tenant', 'contract.room', 'room.property']);
        File::ensureDirectoryExists(storage_path('fonts'));

        return Pdf::loadView('receipts.pdf', compact('receipt'))->setPaper('a4')->download($receipt->receipt_number.'.pdf');
    }
}
