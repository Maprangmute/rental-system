<?php

namespace App\Models;

use App\Enums\MeterType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Meter extends Model
{
    protected $fillable = ['room_id', 'meter_type', 'serial_number', 'active', 'notes'];

    protected function casts(): array
    {
        return [
            'meter_type' => MeterType::class,
            'active' => 'boolean',
            'installed_at' => 'date',
            'removed_at' => 'date',
        ];
    }

    public function room(): BelongsTo
    {
        return $this->belongsTo(Room::class);
    }

    public function readings(): HasMany
    {
        return $this->hasMany(MeterReading::class);
    }
}
