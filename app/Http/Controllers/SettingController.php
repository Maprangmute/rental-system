<?php

namespace App\Http\Controllers;

use App\Models\LineWebhookEvent;
use App\Models\Setting;
use App\Services\LineMessagingService;
use App\Services\NotificationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SettingController extends Controller
{
    public function index(): View
    {
        return view('settings.index', [
            'settings' => Setting::query()->where('group', 'LINE')->pluck('value', 'key'),
            'promptPayIdentifier' => Setting::query()->where('group', 'PROMPTPAY')->where('key', 'identifier')->value('value')
                ?: config('services.promptpay.identifier'),
            'ownerUserId' => app(LineMessagingService::class)->ownerUserId(),
            'webhookEvents' => LineWebhookEvent::query()->latest('received_at')->limit(10)->get(),
        ]);
    }

    public function updateLine(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'enable_invoice_notification' => ['nullable', 'boolean'],
            'enable_due_reminder' => ['nullable', 'boolean'],
            'enable_overdue_reminder' => ['nullable', 'boolean'],
            'enable_owner_reminder' => ['nullable', 'boolean'],
        ]);

        foreach (['enable_invoice_notification', 'enable_due_reminder', 'enable_overdue_reminder', 'enable_owner_reminder'] as $key) {
            Setting::query()->updateOrCreate(
                ['group' => 'LINE', 'key' => $key],
                ['value' => (string) (int) ($data[$key] ?? false), 'type' => 'boolean']
            );
        }

        return back()->with('status', 'บันทึกการตั้งค่า LINE เรียบร้อย');
    }

    public function setOwnerUser(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'owner_user_id' => ['required', 'string', 'max:120'],
        ]);

        Setting::query()->updateOrCreate(
            ['group' => 'LINE', 'key' => 'owner_user_id'],
            ['value' => $data['owner_user_id'], 'type' => 'string']
        );

        return back()->with('status', 'บันทึก Owner Line User ID เรียบร้อย');
    }

    public function updatePromptPay(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'identifier' => ['required', 'string', 'max:30'],
        ]);

        Setting::query()->updateOrCreate(
            ['group' => 'PROMPTPAY', 'key' => 'identifier'],
            ['value' => preg_replace('/\D+/', '', $data['identifier']), 'type' => 'string']
        );

        return back()->with('status', 'บันทึกบัญชีรับเงินเรียบร้อย');
    }

    public function testLine(NotificationService $notificationService, LineMessagingService $line): RedirectResponse
    {
        $notificationService->queueLine(
            'line_test',
            null,
            $line->ownerUserId(),
            'ทดสอบการเชื่อมต่อ LINE จากระบบบริหารห้องเช่า',
            'line-test-'.now()->format('YmdHi')
        );

        return back()->with('status', 'ส่งงานทดสอบ LINE เข้าคิวแล้ว หากยังไม่ได้ตั้งค่า ระบบจะบันทึกเป็นข้ามเพราะยังไม่ได้ตั้งค่า');
    }
}
