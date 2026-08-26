<?php

namespace App\Models;

use App\Enums\MaintenanceStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class MaintenanceRequest extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'room_id',
        'contract_id',
        'category',
        'description',
        'photos',
        'reported_date',
        'status',
        'estimated_cost',
        'actual_cost',
        'notes',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'photos' => 'array',
            'reported_date' => 'date',
            'status' => MaintenanceStatus::class,
            'estimated_cost' => 'decimal:2',
            'actual_cost' => 'decimal:2',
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
}
