<?php

namespace App\Services;

use App\Enums\PaymentStatus;
use App\Models\Invoice;
use App\Models\Payment;
use Illuminate\Support\Facades\DB;

class PaymentService
{
    public function __construct(
        private readonly NumberSequenceService $sequence,
        private readonly PaymentAllocationService $allocationService,
        private readonly ReceiptService $receiptService,
        private readonly AuditLogService $auditLog,
        private readonly UtilityCalculationService $money,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function createAndAllocate(Invoice $invoice, array $data): Payment
    {
        return DB::transaction(function () use ($invoice, $data): Payment {
            $invoice = Invoice::query()->with('contract')->lockForUpdate()->findOrFail($invoice->id);

            $payment = Payment::query()->create([
                'payment_number' => $this->sequence->next('PAY'),
                'tenant_id' => $invoice->tenant_id,
                'contract_id' => $invoice->contract_id,
                'payment_date' => $data['payment_date'] ?? now()->toDateString(),
                'amount' => $data['amount'],
                'allocated_amount' => '0.00',
                'unallocated_amount' => $data['amount'],
                'payment_method' => $data['payment_method'],
                'transaction_reference' => $data['transaction_reference'] ?? null,
                'status' => PaymentStatus::Completed,
                'source' => $data['source'] ?? 'MANUAL',
                'payment_submission_id' => $data['payment_submission_id'] ?? null,
                'verified_at' => now(),
                'verified_by' => auth()->id(),
                'received_by' => auth()->id(),
                'notes' => $data['notes'] ?? null,
            ]);

            $allocatable = bccomp($payment->amount, $invoice->outstanding_amount, 2) > 0
                ? $invoice->outstanding_amount
                : $payment->amount;

            if (bccomp($allocatable, '0', 2) > 0) {
                $this->allocationService->allocate($payment, $invoice, $allocatable);
            }

            $payment->refresh();
            $this->receiptService->issueForPayment($payment);
            $this->auditLog->log('payment_completed', $payment, null, $payment->toArray());

            return $payment->fresh(['allocations.invoice', 'receipt']);
        });
    }

    public function reverse(Payment $payment, string $reason): Payment
    {
        return DB::transaction(function () use ($payment, $reason): Payment {
            $payment = Payment::query()->with('allocations.invoice', 'receipt')->lockForUpdate()->findOrFail($payment->id);
            $old = $payment->toArray();

            $payment->update([
                'status' => PaymentStatus::Reversed,
                'reversal_reason' => $reason,
                'reversed_by' => auth()->id(),
                'reversed_at' => now(),
            ]);

            foreach ($payment->allocations as $allocation) {
                $this->allocationService->recalculateInvoice($allocation->invoice);
            }

            if ($payment->receipt) {
                $payment->receipt->update(['status' => 'VOID']);
            }

            $this->auditLog->log('payment_reversed', $payment, $old, $payment->fresh()->toArray());

            return $payment->refresh();
        });
    }
}
