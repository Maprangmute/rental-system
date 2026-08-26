<?php

namespace App\Models;

use App\Enums\MoveOutSettlementStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class MoveOutSettlement extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'contract_id',
        'tenant_id',
        'room_id',
        'move_out_date',
        'final_electricity_previous',
        'final_electricity_current',
        'final_electricity_amount',
        'final_water_previous',
        'final_water_current',
        'final_water_amount',
        'damage_amount',
        'outstanding_amount',
        'deposit_remaining_before',
        'total_deduction',
        'refund_amount',
        'tenant_pay_amount',
        'status',
        'confirmed_at',
        'confirmed_by',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'move_out_date' => 'date',
            'final_electricity_previous' => 'decimal:2',
            'final_electricity_current' => 'decimal:2',
            'final_electricity_amount' => 'decimal:2',
            'final_water_previous' => 'decimal:2',
            'final_water_current' => 'decimal:2',
            'final_water_amount' => 'decimal:2',
            'damage_amount' => 'decimal:2',
            'outstanding_amount' => 'decimal:2',
            'deposit_remaining_before' => 'decimal:2',
            'total_deduction' => 'decimal:2',
            'refund_amount' => 'decimal:2',
            'tenant_pay_amount' => 'decimal:2',
            'status' => MoveOutSettlementStatus::class,
            'confirmed_at' => 'datetime',
        ];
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
}
