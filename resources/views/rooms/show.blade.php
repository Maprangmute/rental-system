@extends('layouts.app')

@section('title', 'ห้อง '.$room->room_number)
@section('subtitle', $room->property->name)

@section('actions')
    @if ($room->status->value === 'VACANT')
        <a href="{{ route('move-ins.create', ['room_id' => $room->id]) }}" class="rounded-md bg-zinc-950 px-3 py-2 text-sm font-semibold text-white hover:bg-zinc-800">ย้ายเข้า</a>
    @else
        <a href="{{ route('meters.batch', ['room_id' => $room->id]) }}" class="rounded-md bg-zinc-950 px-3 py-2 text-sm font-semibold text-white hover:bg-zinc-800">จดมิเตอร์</a>
    @endif
    <a href="{{ route('rooms.edit', $room) }}" class="rounded-md border border-zinc-300 px-3 py-2 text-sm font-semibold text-zinc-700">แก้ไข</a>
@endsection

@section('content')
    <div class="grid gap-4 lg:grid-cols-4">
        <div class="rounded-md border border-zinc-200 bg-white p-4">
            <div class="text-sm text-zinc-500">สถานะห้อง</div>
            <div class="mt-2 text-lg font-semibold">{{ \App\Support\ThaiLabel::enum($room->status) }}</div>
        </div>
        <div class="rounded-md border border-zinc-200 bg-white p-4">
            <div class="text-sm text-zinc-500">ค่าเช่ารายเดือน</div>
            <div class="mt-2 text-lg font-semibold">{{ number_format($room->default_monthly_rate, 2) }}</div>
        </div>
        <div class="rounded-md border border-zinc-200 bg-white p-4">
            <div class="text-sm text-zinc-500">ค่าไฟ / ค่าน้ำ</div>
            <div class="mt-2 text-lg font-semibold">{{ number_format($room->default_electricity_rate, 2) }} / {{ number_format($room->default_water_rate, 2) }}</div>
        </div>
        <div class="rounded-md border border-zinc-200 bg-white p-4">
            <div class="text-sm text-zinc-500">เงินประกันเริ่มต้น</div>
            <div class="mt-2 text-lg font-semibold">{{ number_format($room->default_deposit, 2) }}</div>
        </div>
    </div>

    <div class="mt-6 grid gap-4 lg:grid-cols-2">
        <section class="rounded-md border border-zinc-200 bg-white p-5">
            <h2 class="mb-4 font-semibold">สัญญาปัจจุบัน</h2>
            @if ($room->activeContract)
                <dl class="grid gap-3 text-sm sm:grid-cols-2">
                    <div><dt class="text-zinc-500">ผู้เช่า</dt><dd class="font-medium">{{ $room->activeContract->tenant->full_name }}</dd></div>
                    <div><dt class="text-zinc-500">เลขสัญญา</dt><dd class="font-medium">{{ $room->activeContract->contract_number }}</dd></div>
                    <div><dt class="text-zinc-500">วันที่เริ่ม</dt><dd class="font-medium">{{ \App\Support\ThaiDate::date($room->activeContract->start_date) }}</dd></div>
                    <div><dt class="text-zinc-500">สถานะ</dt><dd class="font-medium">{{ \App\Support\ThaiLabel::enum($room->activeContract->status) }}</dd></div>
                    <div><dt class="text-zinc-500">ค่าเช่าตามสัญญา</dt><dd class="font-medium">{{ number_format($room->activeContract->monthly_rate, 2) }}</dd></div>
                    <div><dt class="text-zinc-500">เงินประกันที่ต้องเก็บ</dt><dd class="font-medium">{{ number_format($room->activeContract->deposit_required, 2) }}</dd></div>
                </dl>
            @else
                <p class="text-sm text-zinc-500">ยังไม่มีสัญญาที่ใช้งานอยู่</p>
            @endif
        </section>

        <section class="rounded-md border border-zinc-200 bg-white p-5">
            <h2 class="mb-4 font-semibold">บิลปัจจุบัน</h2>
            <dl class="grid gap-3 text-sm sm:grid-cols-2">
                <div><dt class="text-zinc-500">ร่างบิลล่าสุด</dt><dd class="font-medium">{{ $room->latestBillingDraft?->billingCycle?->cycle_name ?? '-' }}</dd></div>
                <div><dt class="text-zinc-500">สถานะร่างบิล</dt><dd class="font-medium">{{ \App\Support\ThaiLabel::enum($room->latestBillingDraft?->status) }}</dd></div>
                <div><dt class="text-zinc-500">ใบแจ้งหนี้ล่าสุด</dt><dd class="font-medium">@if ($room->latestInvoice)<a class="hover:underline" href="{{ route('invoices.show', $room->latestInvoice) }}">{{ $room->latestInvoice->invoice_number }}</a>@else - @endif</dd></div>
                <div><dt class="text-zinc-500">สถานะใบแจ้งหนี้</dt><dd class="font-medium">{{ \App\Support\ThaiLabel::enum($room->latestInvoice?->status) }}</dd></div>
            </dl>
        </section>

        <section class="rounded-md border border-zinc-200 bg-white p-5">
            <h2 class="mb-4 font-semibold">มิเตอร์ล่าสุด</h2>
            <div class="space-y-3 text-sm">
                @forelse ($room->meterReadings as $reading)
                    <div class="flex items-center justify-between rounded-md bg-zinc-50 px-3 py-2">
                        <div>
                            <div class="font-medium">{{ \App\Support\ThaiLabel::enum($reading->meter_type) }}</div>
                            <div class="text-zinc-500">{{ \App\Support\ThaiDate::date($reading->reading_date) }} {{ $reading->is_initial ? 'เริ่มต้น' : '' }}</div>
                        </div>
                        <div class="font-semibold">{{ number_format($reading->current_reading, 2) }}</div>
                    </div>
                @empty
                    <p class="text-zinc-500">ยังไม่มีการจดมิเตอร์</p>
                @endforelse
            </div>
        </section>
    </div>
@endsection
