<?php

namespace App\Models;

use App\Enums\PaymentSubmissionStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class PaymentSubmission extends Model
{
    protected $fillable = [
        'invoice_id',
        'tenant_id',
        'submitted_amount',
        'slip_path',
        'file_hash',
        'qr_payload',
        'transaction_reference',
        'detected_amount',
        'verification_provider',
        'verification_status',
        'verification_message',
        'raw_response',
        'submitted_at',
        'verified_at',
        'verified_by',
    ];

    protected function casts(): array
    {
        return [
            'submitted_amount' => 'decimal:2',
            'detected_amount' => 'decimal:2',
            'verification_status' => PaymentSubmissionStatus::class,
            'raw_response' => 'array',
            'submitted_at' => 'datetime',
            'verified_at' => 'datetime',
        ];
    }

    public function invoice(): BelongsTo
    {
        return $this->belongsTo(Invoice::class);
    }

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }

    public function payment(): HasOne
    {
        return $this->hasOne(Payment::class);
    }
}
