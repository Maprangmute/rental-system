<?php

namespace App\Models;

use App\Enums\RoomStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

class Room extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'property_id',
        'building_id',
        'floor_id',
        'room_number',
        'room_type',
        'description',
        'default_monthly_rate',
        'default_daily_rate',
        'default_deposit',
        'default_electricity_rate',
        'default_water_rate',
        'status',
        'active',
        'notes',
        'cleaned_at',
    ];

    protected function casts(): array
    {
        return [
            'default_monthly_rate' => 'decimal:2',
            'default_daily_rate' => 'decimal:2',
            'default_deposit' => 'decimal:2',
            'default_electricity_rate' => 'decimal:2',
            'default_water_rate' => 'decimal:2',
            'active' => 'boolean',
            'status' => RoomStatus::class,
            'cleaned_at' => 'datetime',
        ];
    }

    public function property(): BelongsTo
    {
        return $this->belongsTo(Property::class);
    }

    public function building(): BelongsTo
    {
        return $this->belongsTo(Building::class);
    }

    public function floor(): BelongsTo
    {
        return $this->belongsTo(Floor::class);
    }

    public function contracts(): HasMany
    {
        return $this->hasMany(Contract::class);
    }

    public function activeContract(): HasOne
    {
        return $this->hasOne(Contract::class)->where('status', 'ACTIVE')->latestOfMany();
    }

    public function meters(): HasMany
    {
        return $this->hasMany(Meter::class);
    }

    public function meterReadings(): HasMany
    {
        return $this->hasMany(MeterReading::class);
    }

    public function billingDrafts(): HasMany
    {
        return $this->hasMany(BillingDraft::class);
    }

    public function latestBillingDraft(): HasOne
    {
        return $this->hasOne(BillingDraft::class)->latestOfMany();
    }

    public function invoices(): HasMany
    {
        return $this->hasMany(Invoice::class);
    }

    public function latestInvoice(): HasOne
    {
        return $this->hasOne(Invoice::class)->latestOfMany();
    }

    public function maintenanceRequests(): HasMany
    {
        return $this->hasMany(MaintenanceRequest::class);
    }
}
