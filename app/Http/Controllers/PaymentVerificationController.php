<?php

namespace App\Http\Controllers;

use App\Enums\PaymentSubmissionStatus;
use App\Http\Requests\VerifyPaymentSubmissionRequest;
use App\Models\PaymentSubmission;
use App\Services\PaymentService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class PaymentVerificationController extends Controller
{
    public function index(): View
    {
        return view('payments.verify', [
            'submissions' => PaymentSubmission::query()
                ->with(['invoice.room', 'invoice.tenant'])
                ->latest('submitted_at')
                ->paginate(20),
        ]);
    }

    public function update(PaymentSubmission $paymentSubmission, VerifyPaymentSubmissionRequest $request, PaymentService $paymentService): RedirectResponse
    {
        $data = $request->validated();

        if ($data['action'] === 'reject') {
            $paymentSubmission->update([
                'verification_status' => PaymentSubmissionStatus::Rejected,
                'verification_message' => $data['message'] ?? 'เจ้าของปฏิเสธสลิป',
            ]);

            return back()->with('status', 'ปฏิเสธสลิปแล้ว');
        }

        if ($data['action'] === 'mismatch') {
            $paymentSubmission->update([
                'verification_status' => PaymentSubmissionStatus::AmountMismatch,
                'verification_message' => $data['message'] ?? 'ยอดเงินไม่ตรง',
            ]);

            return back()->with('status', 'บันทึกว่ายอดไม่ตรงแล้ว');
        }

        if ($paymentSubmission->verification_status->value === 'DUPLICATE') {
            return back()->withErrors(['submission' => 'สลิปนี้ซ้ำ ไม่สามารถยืนยันเป็นการชำระเงินได้']);
        }

        if ($paymentSubmission->verification_status->value === 'WRONG_RECEIVER') {
            return back()->withErrors(['submission' => 'บัญชีผู้รับไม่ตรงกับบัญชีรับเงินที่ตั้งค่าไว้ ไม่ควรยืนยันรายการนี้']);
        }

        $paymentSubmission->update([
            'verification_status' => PaymentSubmissionStatus::ManualVerified,
            'verified_at' => now(),
            'verified_by' => auth()->id(),
        ]);

        $paymentService->createAndAllocate($paymentSubmission->invoice, [
            'amount' => $data['amount'] ?? $paymentSubmission->submitted_amount ?? $paymentSubmission->invoice->outstanding_amount,
            'payment_date' => now()->toDateString(),
            'payment_method' => 'BANK_TRANSFER',
            'transaction_reference' => $paymentSubmission->transaction_reference,
            'source' => 'SLIP',
            'payment_submission_id' => $paymentSubmission->id,
        ]);

        return back()->with('status', 'ตรวจสลิปและสร้างรายการชำระเงินแล้ว');
    }
}
