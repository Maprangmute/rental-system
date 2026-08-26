<?php

namespace App\Services;

use App\Enums\NotificationChannel;
use App\Enums\NotificationStatus;
use App\Jobs\SendLineNotificationJob;
use App\Models\NotificationLog;
use Illuminate\Database\Eloquent\Model;

class NotificationService
{
    public function queueLine(string $event, ?Model $notifiable, ?string $recipient, string $message, ?string $dedupeKey = null): NotificationLog
    {
        $payload = [
            'channel' => NotificationChannel::Line,
            'event' => $event,
            'notifiable_type' => $notifiable?->getMorphClass(),
            'notifiable_id' => $notifiable?->getKey(),
            'recipient' => $recipient,
            'message' => $message,
            'status' => NotificationStatus::Pending,
            'dedupe_key' => $dedupeKey,
        ];

        $log = $dedupeKey
            ? NotificationLog::query()->firstOrCreate(['dedupe_key' => $dedupeKey], $payload)
            : NotificationLog::query()->create($payload);

        if (! $log->wasRecentlyCreated && $dedupeKey) {
            return $log;
        }

        SendLineNotificationJob::dispatch($log);

        return $log;
    }
}
