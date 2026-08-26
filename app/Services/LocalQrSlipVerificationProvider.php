<?php

namespace App\Services;

use App\Enums\PaymentSubmissionStatus;
use App\Models\Invoice;
use chillerlan\QRCode\QRCode;
use chillerlan\QRCode\QROptions;
use Throwable;

class LocalQrSlipVerificationProvider
{
    public function __construct(private readonly PromptPayQrService $promptPay) {}

    /**
     * @return array<string, mixed>
     */
    public function verify(Invoice $invoice, string $filePath, ?string $submittedAmount = null): array
    {
        try {
            $payload = (string) (new QRCode(new QROptions([
                'readerGrayscale' => true,
                'readerIncreaseContrast' => true,
            ])))->readFromFile($filePath);
        } catch (Throwable $exception) {
            return [
                'provider' => 'LOCAL_QR',
                'status' => PaymentSubmissionStatus::Pending,
                'message' => 'อ่าน QR จากรูปไม่ได้ กรุณาตรวจสอบด้วยตนเอง',
                'error' => $exception->getMessage(),
            ];
        }

        $parsed = $this->promptPay->parsePayload($payload);
        $bankSlipReference = $this->bankSlipReference($payload);

        if (! ($parsed['crc_valid'] ?? false) && $bankSlipReference) {
            return [
                'provider' => 'LOCAL_QR_BANK_SLIP',
                'status' => PaymentSubmissionStatus::Pending,
                'message' => 'อ่าน QR สลิปธนาคารได้และพบเลขอ้างอิง แต่ต้องเชื่อมบริการตรวจสลิปภายนอกเพื่อยืนยันยอด/ผู้รับอัตโนมัติ',
                'payload' => $payload,
                'reference' => $bankSlipReference,
                'raw' => [
                    ...$parsed,
                    'bank_slip_reference' => $bankSlipReference,
                    'bank_slip_qr' => true,
                    'manual_review_reason' => 'Bank slip QR contains a verification reference. Automatic transfer confirmation requires an external slip verification provider.',
                ],
            ];
        }

        $status = PaymentSubmissionStatus::Verified;
        $message = 'อ่าน QR สำเร็จ รอเจ้าของยืนยันการชำระเงิน';

        if (! ($parsed['crc_valid'] ?? false)) {
            return [
                'provider' => 'LOCAL_QR',
                'status' => PaymentSubmissionStatus::Pending,
                'message' => 'อ่าน QR ได้ แต่ไม่ใช่ QR ชำระเงินหรือ QR สลิปธนาคารที่ระบบรู้จัก',
                'payload' => $payload,
                'raw' => $parsed,
            ];
        }

        $expectedReceiver = $this->promptPay->receiverForIdentifier();
        if ($expectedReceiver && ($parsed['receiver'] ?? null) && $parsed['receiver'] !== $expectedReceiver) {
            $status = PaymentSubmissionStatus::WrongReceiver;
            $message = 'บัญชีผู้รับใน QR ไม่ตรงกับบัญชีรับเงินที่ตั้งค่าไว้';
        }

        $expectedAmount = $submittedAmount ?: $invoice->outstanding_amount;
        if (($parsed['amount'] ?? null) && bccomp((string) $parsed['amount'], (string) $expectedAmount, 2) !== 0) {
            $status = PaymentSubmissionStatus::AmountMismatch;
            $message = 'ยอดเงินใน QR ไม่ตรงกับยอดที่ผู้เช่ากรอก';
        }

        return [
            'provider' => 'LOCAL_QR',
            'status' => $status,
            'message' => $message,
            'payload' => $payload,
            'amount' => $parsed['amount'] ?? null,
            'receiver' => $parsed['receiver'] ?? null,
            'reference' => $parsed['reference'] ?? null,
            'raw' => $parsed,
        ];
    }

    private function bankSlipReference(string $payload): ?string
    {
        if (preg_match('/(20\d{6}[A-Za-z0-9]+?)(?=51\d{2}TH|$)/', $payload, $matches)) {
            return $matches[1];
        }

        return null;
    }
}
