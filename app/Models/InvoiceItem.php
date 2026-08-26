<?php

namespace App\Models;

use App\Enums\BillingItemType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

class InvoiceItem extends Model
{
    protected $fillable = [
        'invoice_id',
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

    protected static function booted(): void
    {
        static::updating(function (InvoiceItem $item): void {
            if ($item->invoice?->locked_at) {
                throw new LogicException('Issued invoice items are locked. Void and regenerate instead.');
            }
        });

        static::deleting(function (InvoiceItem $item): void {
            if ($item->invoice?->locked_at) {
                throw new LogicException('Issued invoice items are locked. Void and regenerate instead.');
            }
        });
    }

    public function invoice(): BelongsTo
    {
        return $this->belongsTo(Invoice::class);
    }
}
