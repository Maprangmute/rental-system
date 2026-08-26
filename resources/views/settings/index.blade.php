@extends('layouts.app')

@section('title', 'ตั้งค่า')
@section('subtitle', 'LINE, QR โอนเงิน และการแจ้งเตือน')

@section('content')
    <section class="rounded-md border border-zinc-200 bg-white p-5">
        <h2 class="mb-4 font-semibold">PromptPay / QR โอนเงิน</h2>
        <form method="POST" action="{{ route('settings.promptpay.update') }}" class="grid gap-3 sm:grid-cols-[1fr_auto] sm:items-end">
            @csrf
            <label class="grid gap-1 text-sm font-medium">
                <span>เบอร์โทรศัพท์ PromptPay ที่ใช้รับเงิน</span>
                <input type="text" name="identifier" value="{{ old('identifier', $promptPayIdentifier) }}" class="h-12 rounded-md border border-zinc-300 px-3 text-base shadow-sm focus:border-zinc-950 focus:ring-zinc-950" placeholder="เช่น 0853963877">
            </label>
            <button class="h-12 rounded-md bg-zinc-950 px-4 text-sm font-semibold text-white">บันทึก PromptPay</button>
        </form>
        <p class="mt-2 text-xs text-zinc-500">ระบบจะสร้าง QR โอนเงินจากยอดค้างชำระของแต่ละใบแจ้งหนี้อัตโนมัติ</p>
    </section>

    <section class="mt-6 rounded-md border border-zinc-200 bg-white p-5">
        <h2 class="mb-4 font-semibold">LINE Messaging API</h2>
        <dl class="mb-5 grid gap-3 text-sm sm:grid-cols-3">
            <div><dt class="text-zinc-500">Channel</dt><dd class="font-semibold">{{ config('services.line.channel_access_token') ? 'ตั้งค่าแล้ว' : 'ยังไม่ได้ตั้งค่า' }}</dd></div>
            <div><dt class="text-zinc-500">Owner Line User ID</dt><dd class="font-semibold">{{ $ownerUserId ?: 'ยังไม่ได้ตั้งค่า' }}</dd></div>
            <div><dt class="text-zinc-500">สถานะ</dt><dd class="font-semibold">{{ config('services.line.channel_access_token') && $ownerUserId ? 'พร้อมส่ง' : 'ทำงานต่อได้ แต่จะข้ามการส่ง LINE' }}</dd></div>
        </dl>
        <form method="POST" action="{{ route('settings.line.update') }}" class="space-y-3">
            @csrf
            @foreach ([
                'enable_invoice_notification' => 'ส่งแจ้งเตือนใบแจ้งหนี้',
                'enable_due_reminder' => 'แจ้งเตือนก่อนครบกำหนด',
                'enable_overdue_reminder' => 'แจ้งเตือนค้างชำระ',
                'enable_owner_reminder' => 'สรุปงานประจำวันให้เจ้าของ',
            ] as $key => $label)
                <label class="flex items-center gap-3 text-sm font-medium"><input type="checkbox" name="{{ $key }}" value="1" @checked(($settings[$key] ?? '0') === '1')>{{ $label }}</label>
            @endforeach
            <div class="border-t border-zinc-200 pt-4">
                <button class="rounded-md bg-zinc-950 px-3 py-2 text-sm font-semibold text-white">บันทึกตั้งค่า LINE</button>
            </div>
        </form>
        <form method="POST" action="{{ route('settings.line.test') }}" class="mt-3">@csrf<button class="rounded-md border border-zinc-300 px-3 py-2 text-sm font-semibold">ส่งข้อความทดสอบ</button></form>
    </section>

    <section class="mt-6 rounded-md border border-zinc-200 bg-white p-5">
        <h2 class="mb-2 font-semibold">LINE Webhook Events ล่าสุด</h2>
        <p class="mb-4 text-sm text-zinc-500">ให้เจ้าของทัก LINE OA แล้วดูค่า userId ตรงนี้ จากนั้นกดใช้เป็น Owner</p>
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-zinc-200 text-sm">
                <thead class="bg-zinc-50 text-left text-xs font-semibold uppercase text-zinc-500">
                    <tr><th class="px-3 py-3">เวลา</th><th class="px-3 py-3">ประเภท</th><th class="px-3 py-3">userId</th><th class="px-3 py-3">ข้อความ</th><th class="px-3 py-3"></th></tr>
                </thead>
                <tbody class="divide-y divide-zinc-100">
                    @forelse ($webhookEvents as $event)
                        <tr>
                            <td class="px-3 py-3">{{ \App\Support\ThaiDate::date($event->received_at) }} {{ $event->received_at->format('H:i') }}</td>
                            <td class="px-3 py-3">{{ $event->event_type }}</td>
                            <td class="px-3 py-3 font-mono text-xs">{{ $event->user_id ?? '-' }}</td>
                            <td class="px-3 py-3">{{ $event->message_text ?? '-' }}</td>
                            <td class="px-3 py-3 text-right">
                                @if ($event->user_id)
                                    <form method="POST" action="{{ route('settings.line.owner-user') }}">
                                        @csrf
                                        <input type="hidden" name="owner_user_id" value="{{ $event->user_id }}">
                                        <button class="rounded-md border border-zinc-300 px-3 py-2 text-sm font-semibold">ใช้เป็น Owner</button>
                                    </form>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="px-3 py-8 text-center text-zinc-500">ยังไม่มี webhook event ให้เจ้าของทัก LINE OA ก่อน</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
@endsection
