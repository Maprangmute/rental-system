<?php

namespace App\Models;

use App\Enums\OccupantRelationship;
use App\Enums\OccupantStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Occupant extends Model
{
    protected $fillable = ['contract_id', 'name', 'relationship', 'status', 'notes'];

    protected function casts(): array
    {
        return [
            'relationship' => OccupantRelationship::class,
            'status' => OccupantStatus::class,
        ];
    }

    public function contract(): BelongsTo
    {
        return $this->belongsTo(Contract::class);
    }
}
