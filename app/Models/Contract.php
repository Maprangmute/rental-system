<?php

namespace App\Models;

use App\Enums\ContractStatus;
use App\Enums\DailyUtilityMode;
use App\Enums\ProrateMethod;
use App\Enums\RentalType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

class Contract extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'contract_number',
        'room_id',
        'tenant_id',
        'rental_type',
        'start_date',
        'expected_end_date',
        'actual_end_date',
        'monthly_rate',
        'daily_rate',
        'daily_utility_mode',
        'deposit_required',
        'electricity_rate',
        'water_rate',
        'due_day',
        'grace_period_days',
        'prorate_method',
        'status',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'rental_type' => RentalType::class,
            'daily_utility_mode' => DailyUtilityMode::class,
            'status' => ContractStatus::class,
            'prorate_method' => ProrateMethod::class,
            'start_date' => 'date',
            'expected_end_date' => 'date',
            'actual_end_date' => 'date',
            'monthly_rate' => 'decimal:2',
            'daily_rate' => 'decimal:2',
            'deposit_required' => 'decimal:2',
            'electricity_rate' => 'decimal:2',
            'water_rate' => 'decimal:2',
            'due_day' => 'integer',
            'grace_period_days' => 'integer',
        ];
    }

    public function room(): BelongsTo
    {
        return $this->belongsTo(Room::class);
    }

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }

    public function occupants(): HasMany
    {
        return $this->hasMany(Occupant::class);
    }

    public function deposit(): HasOne
    {
        return $this->hasOne(Deposit::class);
    }

    public function meterReadings(): HasMany
    {
        return $this->hasMany(MeterReading::class);
    }

    public function billingDrafts(): HasMany
    {
        return $this->hasMany(BillingDraft::class);
    }

    public function invoices(): HasMany
    {
        return $this->hasMany(Invoice::class);
    }

    public function damageItems(): HasMany
    {
        return $this->hasMany(DamageItem::class);
    }

    public function moveOutSettlement(): HasOne
    {
        return $this->hasOne(MoveOutSettlement::class);
    }
}
