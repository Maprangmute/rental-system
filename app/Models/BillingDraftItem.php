<?php

namespace App\Models;

use App\Enums\BillingItemType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BillingDraftItem extends Model
{
    protected $fillable = [
        'billing_draft_id',
        'type',
        'description',
        'quantity',
        'unit',
        'unit_price',
        'amount',
        'source_type',
        'source_id',
        'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'type' => BillingItemType::class,
            'quantity' => 'decimal:2',
            'unit_price' => 'decimal:2',
            'amount' => 'decimal:2',
            'sort_order' => 'integer',
        ];
    }

    public function billingDraft(): BelongsTo
    {
        return $this->belongsTo(BillingDraft::class);
    }
}
