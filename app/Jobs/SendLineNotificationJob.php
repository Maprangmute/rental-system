<?php

namespace App\Jobs;

use App\Enums\NotificationStatus;
use App\Models\NotificationLog;
use App\Services\LineMessagingService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Throwable;

class SendLineNotificationJob implements ShouldQueue
{
    use Queueable;

    public function __construct(public NotificationLog $notificationLog) {}

    public function handle(LineMessagingService $line): void
    {
        $log = $this->notificationLog->fresh();

        if (! $line->configured() || blank($log->recipient)) {
            $log->update(['status' => NotificationStatus::SkippedConfig]);

            return;
        }

        try {
            $response = $line->push($log->recipient, $log->message);
            $log->update([
                'status' => NotificationStatus::Sent,
                'response' => $response->json() ?: ['status' => $response->status()],
                'sent_at' => now(),
                'error_message' => null,
            ]);
        } catch (Throwable $exception) {
            $log->update([
                'status' => NotificationStatus::Failed,
                'error_message' => $exception->getMessage(),
            ]);

            throw $exception;
        }
    }
}
