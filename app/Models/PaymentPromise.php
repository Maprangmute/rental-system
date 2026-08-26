<?php

namespace App\Models;

use App\Enums\PaymentPromiseStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PaymentPromise extends Model
{
    protected $fillable = ['invoice_id', 'original_due_date', 'promised_date', 'promised_amount', 'reason', 'notes', 'status', 'created_by', 'resolved_at'];

    protected function casts(): array
    {
        return [
            'original_due_date' => 'date',
            'promised_date' => 'date',
            'promised_amount' => 'decimal:2',
            'status' => PaymentPromiseStatus::class,
            'resolved_at' => 'datetime',
        ];
    }

    public function invoice(): BelongsTo
    {
        return $this->belongsTo(Invoice::class);
    }
}
