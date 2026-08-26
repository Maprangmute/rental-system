<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class LineWebhookEvent extends Model
{
    protected $fillable = ['event_type', 'user_id', 'reply_token', 'message_text', 'payload', 'received_at'];

    protected function casts(): array
    {
        return [
            'payload' => 'array',
            'received_at' => 'datetime',
        ];
    }
}
