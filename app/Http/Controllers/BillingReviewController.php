<?php

namespace App\Http\Controllers;

use App\Enums\BillingDraftStatus;
use App\Http\Requests\ConfirmBillingRequest;
use App\Http\Requests\UpdateBillingDraftItemRequest;
use App\Models\BillingCycle;
use App\Models\BillingDraft;
use App\Models\BillingDraftItem;
use App\Services\BillingCalculationService;
use App\Services\BillingDraftService;
use App\Services\InvoiceService;
use App\Services\NotificationService;
use App\Support\ThaiDate;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class BillingReviewController extends Controller
{
    public function show(BillingCycle $billingCycle): View
    {
        $billingCycle->load([
            'property',
            'drafts.room',
            'drafts.tenant',
            'drafts.items',
            'drafts.invoice',
        ]);

        return view('billing.review.show', compact('billingCycle'));
    }

    public function generate(BillingCycle $billingCycle, BillingDraftService $billingDraftService): RedirectResponse
    {
        $billingDraftService->generateForCycle($billingCycle);

        return redirect()->route('billing.review.show', $billingCycle)->with('status', 'สร้างร่างบิลเรียบร้อย');
    }

    public function recalculate(BillingDraft $billingDraft, BillingDraftService $billingDraftService): RedirectResponse
    {
        $billingDraftService->recalculate($billingDraft);

        return back()->with('status', 'คำนวณร่างบิลใหม่เรียบร้อย');
    }

    public function addItem(BillingDraft $billingDraft, UpdateBillingDraftItemRequest $request, BillingDraftService $billingDraftService): RedirectResponse
    {
        $billingDraftService->addManualItem($billingDraft, $request->validated());

        return back()->with('status', 'เพิ่มรายการบิลเรียบร้อย');
    }

    public function removeItem(BillingDraftItem $billingDraftItem): RedirectResponse
    {
        $billingDraft = $billingDraftItem->billingDraft;
        $billingDraftItem->delete();
        app(BillingCalculationService::class)->recalculate($billingDraft);

        return back()->with('status', 'ลบรายการบิลเรียบร้อย');
    }

    public function confirm(ConfirmBillingRequest $request, InvoiceService $invoiceService, NotificationService $notificationService): RedirectResponse
    {
        $invoices = collect();
        $validated = $request->validated();

        DB::transaction(function () use ($validated, $invoiceService, $invoices): void {
            BillingDraft::query()
                ->whereIn('id', $validated['draft_ids'])
                ->where('status', BillingDraftStatus::Ready->value)
                ->get()
                ->each(fn (BillingDraft $draft) => $invoices->push($invoiceService->issueFromDraft($draft)));
        });

        if ($request->boolean('send_line')) {
            $invoices->each(function ($invoice) use ($notificationService): void {
                $invoice->loadMissing(['tenant', 'room', 'publicTokens']);
                $token = $invoice->publicTokens()->whereNull('revoked_at')->latest()->first();
                $link = $token ? route('public.bill.show', $token->token) : route('invoices.show', $invoice);
                $message = "ใบแจ้งหนี้ห้อง {$invoice->room->room_number}\nรอบ ".ThaiDate::date($invoice->period_start).' - '.ThaiDate::date($invoice->period_end)."\nยอดรวม ".number_format($invoice->total, 2)." บาท\nครบกำหนด ".ThaiDate::date($invoice->due_date)."\nกดลิงก์เพื่อดู QR พร้อมชำระเงิน\n{$link}";

                $notificationService->queueLine('invoice_issued', $invoice, $invoice->tenant->line_user_id, $message, 'invoice-line-'.$invoice->id);
            });
        }

        return back()->with('status', 'ออกใบแจ้งหนี้แล้ว '.$invoices->count().' รายการ');
    }
}
