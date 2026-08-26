<?php

namespace App\Services;

use App\Enums\ReceiptStatus;
use App\Models\Payment;
use App\Models\Receipt;

class ReceiptService
{
    public function __construct(
        private readonly NumberSequenceService $sequence,
        private readonly AuditLogService $auditLog,
    ) {}

    public function issueForPayment(Payment $payment): Receipt
    {
        $receipt = Receipt::query()->firstOrCreate(
            ['payment_id' => $payment->id],
            [
                'receipt_number' => $this->sequence->next('REC'),
                'tenant_id' => $payment->tenant_id,
                'contract_id' => $payment->contract_id,
                'room_id' => $payment->contract?->room_id,
                'issue_date' => now()->toDateString(),
                'amount' => $payment->amount,
                'payment_method' => $payment->payment_method,
                'transaction_reference' => $payment->transaction_reference,
                'status' => ReceiptStatus::Issued,
                'issued_by' => auth()->id(),
            ]
        );

        $this->auditLog->log('receipt_issued', $receipt, null, $receipt->toArray());

        return $receipt;
    }
}
