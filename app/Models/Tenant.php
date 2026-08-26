<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Tenant extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'prefix',
        'first_name',
        'last_name',
        'nickname',
        'citizen_id',
        'passport',
        'phone',
        'email',
        'line_user_id',
        'address',
        'emergency_contact',
        'tenant_photo_path',
        'id_document_path',
        'notes',
    ];

    public function contracts(): HasMany
    {
        return $this->hasMany(Contract::class);
    }

    public function invoices(): HasMany
    {
        return $this->hasMany(Invoice::class);
    }

    public function lineLinkTokens(): HasMany
    {
        return $this->hasMany(TenantLineLinkToken::class);
    }

    public function getFullNameAttribute(): string
    {
        return trim(collect([$this->prefix, $this->first_name, $this->last_name])->filter()->implode(' '));
    }
}
