<?php

namespace App\Models;

use App\Enums\BillingDraftStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class BillingDraft extends Model
{
    protected $fillable = [
        'billing_cycle_id',
        'contract_id',
        'room_id',
        'tenant_id',
        'status',
        'rent_amount',
        'electricity_amount',
        'water_amount',
        'additional_amount',
        'discount_amount',
        'previous_balance',
        'subtotal',
        'total',
        'anomaly_count',
        'warning_message',
        'created_by',
        'reviewed_by',
        'reviewed_at',
        'confirmed_at',
    ];

    protected function casts(): array
    {
        return [
            'status' => BillingDraftStatus::class,
            'rent_amount' => 'decimal:2',
            'electricity_amount' => 'decimal:2',
            'water_amount' => 'decimal:2',
            'additional_amount' => 'decimal:2',
            'discount_amount' => 'decimal:2',
            'previous_balance' => 'decimal:2',
            'subtotal' => 'decimal:2',
            'total' => 'decimal:2',
            'anomaly_count' => 'integer',
            'reviewed_at' => 'datetime',
            'confirmed_at' => 'datetime',
        ];
    }

    public function billingCycle(): BelongsTo
    {
        return $this->belongsTo(BillingCycle::class);
    }

    public function contract(): BelongsTo
    {
        return $this->belongsTo(Contract::class);
    }

    public function room(): BelongsTo
    {
        return $this->belongsTo(Room::class);
    }

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(BillingDraftItem::class);
    }

    public function invoice(): HasOne
    {
        return $this->hasOne(Invoice::class);
    }
}
