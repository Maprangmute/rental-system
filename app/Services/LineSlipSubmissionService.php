<?php

namespace App\Services;

use App\Enums\InvoiceStatus;
use App\Enums\PaymentSubmissionStatus;
use App\Models\Invoice;
use App\Models\PaymentSubmission;
use App\Models\Tenant;
use App\Support\ThaiLabel;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Throwable;

class LineSlipSubmissionService
{
    public function __construct(
        private readonly LineMessagingService $line,
        private readonly SlipVerificationService $slipVerification,
    ) {}

    public function handleImage(string $userId, string $replyToken, string $messageId): void
    {
        if (! $this->line->configured()) {
            return;
        }

        $tenant = Tenant::query()->where('line_user_id', $userId)->first();

        if (! $tenant) {
            $this->line->replyText($replyToken, "ยังไม่พบข้อมูลผู้เช่าที่ผูกกับ LINE นี้\nกรุณาส่งรหัส LINK ที่ได้รับจากเจ้าของก่อน");

            return;
        }

        $invoice = $this->currentInvoice($tenant);

        if (! $invoice) {
            $this->line->replyText($replyToken, "ยังไม่มีใบแจ้งหนี้ค้างชำระในระบบ\nหากเพิ่งชำระแล้ว เจ้าของอาจตรวจสอบเรียบร้อยแล้ว");

            return;
        }

        try {
            $file = $this->downloadImageAsUpload($messageId);
            $submission = $this->slipVerification->storeSubmission($invoice, $file, null);
        } catch (Throwable $exception) {
            report($exception);
            $this->line->replyText($replyToken, "รับรูปสลิปแล้ว แต่อ่านไฟล์ไม่สำเร็จ\nกรุณาส่งรูปใหม่ หรือรอเจ้าของตรวจสอบด้วยตนเอง");

            return;
        }

        $this->line->replyText($replyToken, $this->replyMessage($invoice, $submission));
    }

    private function currentInvoice(Tenant $tenant): ?Invoice
    {
        return Invoice::query()
            ->with(['room', 'tenant'])
            ->where('tenant_id', $tenant->id)
            ->whereIn('status', [
                InvoiceStatus::Issued->value,
                InvoiceStatus::PartiallyPaid->value,
                InvoiceStatus::Overdue->value,
            ])
            ->where('outstanding_amount', '>', 0)
            ->orderBy('due_date')
            ->first();
    }

    private function downloadImageAsUpload(string $messageId): UploadedFile
    {
        $response = $this->line->messageContent($messageId);
        $contentType = (string) $response->header('Content-Type', 'image/jpeg');
        $extension = str_contains($contentType, 'png') ? 'png' : 'jpg';
        $relativePath = 'line-slips/incoming-'.$messageId.'.'.$extension;

        Storage::disk('local')->put($relativePath, $response->body());
        $path = Storage::disk('local')->path($relativePath);

        return new UploadedFile($path, basename($path), $contentType, null, true);
    }

    private function replyMessage(Invoice $invoice, PaymentSubmission $submission): string
    {
        $status = $submission->verification_status;
        $amount = $submission->detected_amount ?: $submission->submitted_amount;
        $amountText = $amount ? number_format((float) $amount, 2).' บาท' : '-';
        $room = $invoice->room->room_number;

        if ($status === PaymentSubmissionStatus::Verified) {
            return "ได้รับสลิปห้อง {$room} แล้ว\nสถานะ: ".ThaiLabel::enum($status)."\nยอดที่อ่านได้: {$amountText}\nยอดตรงกับบิลแล้ว รอเจ้าของกดยืนยันรับเงิน";
        }

        if ($submission->verification_provider === 'LOCAL_QR_BANK_SLIP') {
            return "ได้รับสลิปห้อง {$room} แล้ว\nสถานะ: ".ThaiLabel::enum($status)."\nอ่าน QR สลิปธนาคารได้\nรหัสอ้างอิง: ".($submission->transaction_reference ?: '-')."\nระบบ local อ่านเลขอ้างอิงได้แล้ว แต่ยังไม่ได้เชื่อม API ตรวจสลิปเพื่อยืนยันยอด/ผู้รับอัตโนมัติ รอเจ้าของตรวจยอดและกดยืนยันรับเงิน";
        }

        if ($status === PaymentSubmissionStatus::Duplicate) {
            return "สลิปนี้เคยถูกส่งแล้ว\nสถานะ: ".ThaiLabel::enum($status)."\nระบบไม่สร้างรายการชำระเงินซ้ำ";
        }

        if ($status === PaymentSubmissionStatus::AmountMismatch) {
            return "ยอดในสลิปไม่ตรงกับยอดค้างชำระ\nสถานะ: ".ThaiLabel::enum($status)."\nยอดที่อ่านได้: {$amountText}\nยอดค้างชำระ: ".number_format((float) $invoice->outstanding_amount, 2).' บาท';
        }

        if ($status === PaymentSubmissionStatus::WrongReceiver) {
            return "บัญชีผู้รับใน QR ไม่ตรงกับบัญชีที่ระบบตั้งไว้\nสถานะ: ".ThaiLabel::enum($status)."\nกรุณาตรวจสอบก่อนโอนอีกครั้ง";
        }

        if ($status === PaymentSubmissionStatus::Error) {
            return "อ่าน QR จากสลิปไม่ผ่าน\nสถานะ: ".ThaiLabel::enum($status)."\nกรุณาส่งรูปใหม่ที่เห็น QR ชัดเจน หรือรอเจ้าของตรวจสอบ";
        }

        return "รับสลิปห้อง {$room} แล้ว\nสถานะ: ".ThaiLabel::enum($status)."\nระบบอ่าน QR ไม่ได้หรือข้อมูลไม่ครบ รอเจ้าของตรวจสอบด้วยตนเอง";
    }
}
