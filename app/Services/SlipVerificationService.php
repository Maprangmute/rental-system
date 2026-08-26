<?php

namespace App\Services;

use App\Enums\PaymentSubmissionStatus;
use App\Models\Invoice;
use App\Models\PaymentSubmission;
use Illuminate\Http\UploadedFile;

class SlipVerificationService
{
    public function __construct(private readonly LocalQrSlipVerificationProvider $localQr) {}

    public function storeSubmission(Invoice $invoice, UploadedFile $file, ?string $submittedAmount = null): PaymentSubmission
    {
        $hash = hash_file('sha256', $file->getRealPath());
        $duplicate = PaymentSubmission::query()->where('file_hash', $hash)->exists();
        $verification = $this->verifyQrWhenPossible($invoice, $file, $submittedAmount);
        $path = $file->store('payment-slips', 'local');

        return PaymentSubmission::query()->create([
            'invoice_id' => $invoice->id,
            'tenant_id' => $invoice->tenant_id,
            'submitted_amount' => $submittedAmount,
            'slip_path' => $path,
            'file_hash' => $hash,
            'qr_payload' => $verification['payload'] ?? null,
            'transaction_reference' => $verification['reference'] ?? null,
            'detected_amount' => $verification['amount'] ?? null,
            'verification_provider' => $verification['provider'] ?? 'MANUAL',
            'verification_status' => $duplicate ? PaymentSubmissionStatus::Duplicate : ($verification['status'] ?? PaymentSubmissionStatus::Pending),
            'verification_message' => $duplicate ? 'Slip นี้เคยถูกส่งแล้ว' : ($verification['message'] ?? null),
            'raw_response' => $verification['raw'] ?? null,
            'submitted_at' => now(),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function verifyQrWhenPossible(Invoice $invoice, UploadedFile $file, ?string $submittedAmount): array
    {
        if (! str_starts_with((string) $file->getMimeType(), 'image/')) {
            return [
                'provider' => 'MANUAL',
                'status' => PaymentSubmissionStatus::Pending,
                'message' => 'ไฟล์นี้ไม่ใช่รูปภาพ ระบบจึงรอเจ้าของตรวจสอบด้วยตนเอง',
            ];
        }

        return $this->localQr->verify($invoice, $file->getRealPath(), $submittedAmount);
    }
}
