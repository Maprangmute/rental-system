<?php

use App\Models\BillingDraft;
use App\Models\Invoice;
use App\Models\MaintenanceRequest;
use App\Models\PaymentSubmission;
use App\Models\Setting;
use App\Services\LineMessagingService;
use App\Services\NotificationService;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::call(function (): void {
    $settingsEnabled = Setting::query()
        ->where('group', 'LINE')
        ->where('key', 'enable_owner_reminder')
        ->where('value', '1')
        ->exists();

    if (! $settingsEnabled) {
        return;
    }

    $message = "สรุปงานวันนี้\n"
        .'ร่างบิลรอตรวจ: '.BillingDraft::query()->where('status', 'NEEDS_REVIEW')->count()."\n"
        .'ใบแจ้งหนี้ค้างชำระ: '.Invoice::query()->where('outstanding_amount', '>', 0)->count()."\n"
        .'สลิปรอตรวจ: '.PaymentSubmission::query()->where('verification_status', 'PENDING')->count()."\n"
        .'งานซ่อมเปิดอยู่: '.(Schema::hasTable('maintenance_requests') ? MaintenanceRequest::query()->whereIn('status', ['OPEN', 'IN_PROGRESS'])->count() : 0)."\n"
        .route('dashboard');

    app(NotificationService::class)->queueLine(
        'owner_daily_summary',
        null,
        app(LineMessagingService::class)->ownerUserId(),
        $message,
        'owner-daily-summary-'.now()->toDateString()
    );
})->dailyAt('08:00')->name('owner-line-daily-summary');
