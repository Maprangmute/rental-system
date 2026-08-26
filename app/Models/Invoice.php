<?php

namespace App\Models;

use App\Enums\InvoiceStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use LogicException;

class Invoice extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'invoice_number',
        'billing_cycle_id',
        'billing_draft_id',
        'contract_id',
        'tenant_id',
        'room_id',
        'period_start',
        'period_end',
        'issue_date',
        'due_date',
        'subtotal',
        'discount',
        'total',
        'paid_amount',
        'outstanding_amount',
        'status',
        'issued_at',
        'locked_at',
        'void_reason',
        'voided_by',
        'voided_at',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'period_start' => 'date',
            'period_end' => 'date',
            'issue_date' => 'date',
            'due_date' => 'date',
            'subtotal' => 'decimal:2',
            'discount' => 'decimal:2',
            'total' => 'decimal:2',
            'paid_amount' => 'decimal:2',
            'outstanding_amount' => 'decimal:2',
            'status' => InvoiceStatus::class,
            'issued_at' => 'datetime',
            'locked_at' => 'datetime',
            'voided_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::updating(function (Invoice $invoice): void {
            if (! $invoice->locked_at || $invoice->isVoidingOnly() || $invoice->isPaymentStateOnly()) {
                return;
            }

            $lockedFields = ['subtotal', 'discount', 'total', 'period_start', 'period_end', 'issue_date', 'due_date'];

            if ($invoice->isDirty($lockedFields)) {
                throw new LogicException('Issued invoice financial fields are locked. Void and regenerate instead.');
            }
        });
    }

    public function billingCycle(): BelongsTo
    {
        return $this->belongsTo(BillingCycle::class);
    }

    public function billingDraft(): BelongsTo
    {
        return $this->belongsTo(BillingDraft::class);
    }

    public function contract(): BelongsTo
    {
        return $this->belongsTo(Contract::class);
    }

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }

    public function room(): BelongsTo
    {
        return $this->belongsTo(Room::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(InvoiceItem::class);
    }

    public function paymentAllocations(): HasMany
    {
        return $this->hasMany(PaymentAllocation::class);
    }

    public function publicTokens(): HasMany
    {
        return $this->hasMany(InvoicePublicToken::class);
    }

    public function paymentSubmissions(): HasMany
    {
        return $this->hasMany(PaymentSubmission::class);
    }

    public function isVoidingOnly(): bool
    {
        $allowed = ['status', 'void_reason', 'voided_by', 'voided_at', 'updated_at'];

        return empty(array_diff(array_keys($this->getDirty()), $allowed));
    }

    public function isPaymentStateOnly(): bool
    {
        $allowed = ['paid_amount', 'outstanding_amount', 'status', 'updated_at'];

        return empty(array_diff(array_keys($this->getDirty()), $allowed));
    }
}
