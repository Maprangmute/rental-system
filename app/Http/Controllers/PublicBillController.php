<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreSlipSubmissionRequest;
use App\Models\InvoicePublicToken;
use App\Services\PromptPayQrService;
use App\Services\SlipVerificationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Response;
use Illuminate\View\View;

class PublicBillController extends Controller
{
    public function show(string $token, PromptPayQrService $promptPay): View
    {
        $publicToken = InvoicePublicToken::query()->with(['invoice.items', 'invoice.room.property', 'invoice.tenant', 'invoice.paymentAllocations.payment', 'invoice.paymentSubmissions'])
            ->where('token', $token)
            ->firstOrFail();

        abort_unless($publicToken->isUsable(), 404);
        $publicToken->update(['last_accessed_at' => now()]);

        return view('public.bill', [
            'token' => $publicToken,
            'invoice' => $publicToken->invoice,
            'promptPayPayload' => $promptPay->payloadForInvoice($publicToken->invoice),
            'promptPayQrDataUri' => $promptPay->dataUriForInvoice($publicToken->invoice),
            'promptPayIdentifier' => $promptPay->identifier(),
        ]);
    }

    public function uploadSlip(string $token, StoreSlipSubmissionRequest $request, SlipVerificationService $slipVerification): RedirectResponse
    {
        $publicToken = InvoicePublicToken::query()->with('invoice')->where('token', $token)->firstOrFail();
        abort_unless($publicToken->isUsable(), 404);

        $submission = $slipVerification->storeSubmission(
            $publicToken->invoice,
            $request->file('slip'),
            $request->validated()['submitted_amount'] ?? null
        );

        return back()->with('status', $submission->verification_status->value === 'DUPLICATE'
            ? 'สลิปนี้เคยถูกส่งแล้ว ระบบไม่สร้างการชำระเงินซ้ำ'
            : 'อัปโหลดสลิปแล้ว รอเจ้าของตรวจสอบ');
    }

    public function promptPayQr(string $token, PromptPayQrService $promptPay): Response
    {
        $publicToken = InvoicePublicToken::query()->with('invoice')->where('token', $token)->firstOrFail();
        abort_unless($publicToken->isUsable(), 404);

        $png = $promptPay->pngForInvoice($publicToken->invoice);
        abort_unless($png, 404);

        return response($png, 200, [
            'Content-Type' => 'image/png',
            'Cache-Control' => 'no-store, private',
        ]);
    }
}
