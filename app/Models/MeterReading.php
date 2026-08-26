<?php

namespace App\Models;

use App\Enums\MeterType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MeterReading extends Model
{
    protected $fillable = [
        'room_id',
        'contract_id',
        'billing_cycle_id',
        'meter_id',
        'meter_type',
        'reading_date',
        'previous_reading',
        'current_reading',
        'usage',
        'rate',
        'amount',
        'calculated_amount',
        'meter_photo_path',
        'meter_reset',
        'reset_reason',
        'old_meter_photo_path',
        'new_meter_serial',
        'is_initial',
        'anomaly_status',
        'anomaly_message',
        'recorded_by',
    ];

    protected function casts(): array
    {
        return [
            'meter_type' => MeterType::class,
            'reading_date' => 'date',
            'previous_reading' => 'decimal:2',
            'current_reading' => 'decimal:2',
            'usage' => 'decimal:2',
            'rate' => 'decimal:2',
            'amount' => 'decimal:2',
            'calculated_amount' => 'decimal:2',
            'meter_reset' => 'boolean',
            'is_initial' => 'boolean',
        ];
    }

    public function room(): BelongsTo
    {
        return $this->belongsTo(Room::class);
    }

    public function contract(): BelongsTo
    {
        return $this->belongsTo(Contract::class);
    }

    public function billingCycle(): BelongsTo
    {
        return $this->belongsTo(BillingCycle::class);
    }

    public function meter(): BelongsTo
    {
        return $this->belongsTo(Meter::class);
    }
}
