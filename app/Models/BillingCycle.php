<?php

namespace App\Models;

use App\Enums\BillingCycleStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class BillingCycle extends Model
{
    protected $fillable = [
        'property_id',
        'cycle_name',
        'period_start',
        'period_end',
        'meter_due_date',
        'invoice_issue_date',
        'payment_due_date',
        'status',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'period_start' => 'date',
            'period_end' => 'date',
            'meter_due_date' => 'date',
            'invoice_issue_date' => 'date',
            'payment_due_date' => 'date',
            'status' => BillingCycleStatus::class,
        ];
    }

    public function property(): BelongsTo
    {
        return $this->belongsTo(Property::class);
    }

    public function drafts(): HasMany
    {
        return $this->hasMany(BillingDraft::class);
    }

    public function meterReadings(): HasMany
    {
        return $this->hasMany(MeterReading::class);
    }

    public function invoices(): HasMany
    {
        return $this->hasMany(Invoice::class);
    }
}
