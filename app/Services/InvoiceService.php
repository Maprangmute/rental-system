<?php

namespace App\Services;

use App\Enums\BillingDraftStatus;
use App\Enums\InvoiceStatus;
use App\Models\BillingDraft;
use App\Models\Invoice;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class InvoiceService
{
    public function __construct(
        private readonly NumberSequenceService $numberSequence,
        private readonly BillingDueDateService $dueDateService,
        private readonly AuditLogService $auditLog,
        private readonly PublicInvoiceTokenService $publicTokenService,
    ) {}

    public function issueFromDraft(BillingDraft $draft): Invoice
    {
        return DB::transaction(function () use ($draft): Invoice {
            $draft = BillingDraft::query()->with(['items', 'billingCycle', 'contract'])->lockForUpdate()->findOrFail($draft->id);

            if ($draft->status !== BillingDraftStatus::Ready) {
                throw ValidationException::withMessages([
                    'billing_draft' => 'Only READY billing drafts can be confirmed.',
                ]);
            }

            $existing = Invoice::query()
                ->where('billing_cycle_id', $draft->billing_cycle_id)
                ->where('contract_id', $draft->contract_id)
                ->where('status', '!=', InvoiceStatus::Void->value)
                ->first();

            if ($existing) {
                return $existing;
            }

            $invoice = Invoice::query()->create([
                'invoice_number' => $this->numberSequence->next('INV'),
                'billing_cycle_id' => $draft->billing_cycle_id,
                'billing_draft_id' => $draft->id,
                'contract_id' => $draft->contract_id,
                'tenant_id' => $draft->tenant_id,
                'room_id' => $draft->room_id,
                'period_start' => $draft->billingCycle->period_start,
                'period_end' => $draft->billingCycle->period_end,
                'issue_date' => $draft->billingCycle->invoice_issue_date ?? now()->toDateString(),
                'due_date' => $this->dueDateService->dueDate($draft->contract, $draft->billingCycle)->toDateString(),
                'subtotal' => $draft->subtotal,
                'discount' => $draft->discount_amount,
                'total' => $draft->total,
                'paid_amount' => '0.00',
                'outstanding_amount' => $draft->total,
                'status' => InvoiceStatus::Issued,
                'issued_at' => now(),
                'locked_at' => now(),
                'created_by' => auth()->id(),
            ]);

            foreach ($draft->items()->orderBy('sort_order')->get() as $item) {
                $invoice->items()->create([
                    'type' => $item->type,
                    'description' => $item->description,
                    'quantity' => $item->quantity,
                    'unit' => $item->unit,
                    'unit_price' => $item->unit_price,
                    'amount' => $item->amount,
                    'source_type' => $item->source_type,
                    'source_id' => $item->source_id,
                    'sort_order' => $item->sort_order,
                ]);
            }

            $draft->update([
                'status' => BillingDraftStatus::Confirmed,
                'confirmed_at' => now(),
            ]);

            $this->auditLog->log('invoice_issued', $invoice, null, $invoice->toArray());
            $this->publicTokenService->activeTokenFor($invoice);

            return $invoice->fresh(['items', 'room.property', 'tenant', 'contract', 'billingCycle']);
        });
    }

    public function void(Invoice $invoice, string $reason): Invoice
    {
        return DB::transaction(function () use ($invoice, $reason): Invoice {
            $invoice = Invoice::query()->lockForUpdate()->findOrFail($invoice->id);

            if ($invoice->status === InvoiceStatus::Void) {
                return $invoice;
            }

            $old = $invoice->toArray();

            $invoice->update([
                'status' => InvoiceStatus::Void,
                'void_reason' => $reason,
                'voided_by' => auth()->id(),
                'voided_at' => now(),
            ]);

            if ($invoice->billingDraft) {
                $invoice->billingDraft->update([
                    'status' => BillingDraftStatus::Ready,
                    'confirmed_at' => null,
                ]);
            }

            $this->auditLog->log('invoice_voided', $invoice, $old, $invoice->fresh()->toArray());

            return $invoice->fresh(['items']);
        });
    }
}
