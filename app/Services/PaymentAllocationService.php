<?php

namespace App\Services;

use App\Enums\InvoiceStatus;
use App\Enums\PaymentStatus;
use App\Models\Invoice;
use App\Models\Payment;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PaymentAllocationService
{
    public function __construct(private readonly UtilityCalculationService $money) {}

    public function allocate(Payment $payment, Invoice $invoice, string $amount): void
    {
        DB::transaction(function () use ($payment, $invoice, $amount): void {
            $invoice = Invoice::query()->lockForUpdate()->findOrFail($invoice->id);
            $payment = Payment::query()->lockForUpdate()->findOrFail($payment->id);

            if (bccomp($amount, '0', 2) <= 0) {
                throw ValidationException::withMessages(['amount' => 'ยอดจัดสรรต้องมากกว่า 0']);
            }

            if (bccomp($amount, $invoice->outstanding_amount, 2) > 0) {
                throw ValidationException::withMessages([
                    'amount' => "ยอดชำระ {$amount} มากกว่ายอดคงเหลือ {$invoice->outstanding_amount}",
                ]);
            }

            if (bccomp($amount, $payment->unallocated_amount, 2) > 0) {
                throw ValidationException::withMessages(['amount' => 'ยอดจัดสรรมากกว่ายอดเงินที่เหลือใน Payment']);
            }

            $payment->allocations()->updateOrCreate(
                ['invoice_id' => $invoice->id],
                ['allocated_amount' => $amount]
            );

            $payment->update([
                'allocated_amount' => $this->sumPaymentAllocations($payment),
                'unallocated_amount' => $this->money->money(bcsub($payment->amount, $this->sumPaymentAllocations($payment), 2)),
            ]);

            $this->recalculateInvoice($invoice);
        });
    }

    public function recalculateInvoice(Invoice $invoice): Invoice
    {
        $paid = '0.00';
        $allocations = $invoice->paymentAllocations()
            ->whereHas('payment', fn ($query) => $query->whereIn('status', [PaymentStatus::Completed->value, PaymentStatus::Verified->value]))
            ->pluck('allocated_amount');

        foreach ($allocations as $amount) {
            $paid = bcadd($paid, (string) $amount, 2);
        }

        $outstanding = $this->money->money(bcsub($invoice->total, $paid, 2));
        $status = match (true) {
            bccomp($outstanding, '0', 2) === 0 => InvoiceStatus::Paid,
            bccomp($paid, '0', 2) > 0 => InvoiceStatus::PartiallyPaid,
            now()->toDateString() > $invoice->due_date->toDateString() => InvoiceStatus::Overdue,
            default => InvoiceStatus::Issued,
        };

        $invoice->update([
            'paid_amount' => $this->money->money($paid),
            'outstanding_amount' => $outstanding,
            'status' => $status,
        ]);

        return $invoice->refresh();
    }

    private function sumPaymentAllocations(Payment $payment): string
    {
        $total = '0.00';
        foreach ($payment->allocations()->pluck('allocated_amount') as $amount) {
            $total = bcadd($total, (string) $amount, 2);
        }

        return $this->money->money($total);
    }
}
