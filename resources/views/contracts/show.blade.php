@extends('layouts.app')

@section('title', $contract->contract_number)
@section('subtitle', 'ห้อง '.$contract->room->room_number.' · '.$contract->tenant->full_name)

@section('actions')
    @if ($contract->status->value === 'ACTIVE')
        <a href="{{ route('move-outs.create', $contract) }}" class="rounded-md bg-zinc-950 px-3 py-2 text-sm font-semibold text-white">ย้ายออก</a>
    @endif
@endsection

@section('content')
    <div class="grid gap-4 lg:grid-cols-3">
        <section class="rounded-md border border-zinc-200 bg-white p-5">
            <h2 class="mb-4 font-semibold">ข้อมูลสัญญา</h2>
            <dl class="space-y-3 text-sm">
                <div><dt class="text-zinc-500">สถานะ</dt><dd class="font-semibold">{{ \App\Support\ThaiLabel::enum($contract->status) }}</dd></div>
                <div><dt class="text-zinc-500">ประเภท</dt><dd>{{ \App\Support\ThaiLabel::enum($contract->rental_type) }}</dd></div>
                <div><dt class="text-zinc-500">เริ่ม</dt><dd>{{ \App\Support\ThaiDate::date($contract->start_date) }}</dd></div>
                <div><dt class="text-zinc-500">สิ้นสุดจริง</dt><dd>{{ \App\Support\ThaiDate::date($contract->actual_end_date) }}</dd></div>
                <div><dt class="text-zinc-500">ค่าเช่า</dt><dd>{{ number_format($contract->monthly_rate ?? $contract->daily_rate, 2) }}</dd></div>
            </dl>
        </section>
        <section class="rounded-md border border-zinc-200 bg-white p-5">
            <h2 class="mb-4 font-semibold">เงินประกัน</h2>
            <dl class="space-y-3 text-sm">
                <div><dt class="text-zinc-500">ต้องเก็บ</dt><dd>{{ number_format($contract->deposit?->required_amount ?? 0, 2) }}</dd></div>
                <div><dt class="text-zinc-500">คงเหลือ</dt><dd class="font-semibold">{{ $contract->deposit ? number_format((float) app(\App\Services\DepositService::class)->remaining($contract->deposit), 2) : '0.00' }}</dd></div>
            </dl>
        </section>
        <section class="rounded-md border border-zinc-200 bg-white p-5">
            <h2 class="mb-4 font-semibold">ต่อสัญญา</h2>
            <form method="POST" action="{{ route('contracts.renew', $contract) }}" class="space-y-3">
                @csrf
                <label class="block"><span class="text-sm font-medium text-zinc-700">ค่าเช่าใหม่</span><input name="monthly_rate" type="number" step="0.01" min="0" value="{{ old('monthly_rate', $contract->monthly_rate) }}"></label>
                <label class="block"><span class="text-sm font-medium text-zinc-700">หมายเหตุ</span><textarea name="notes" rows="2"></textarea></label>
                <button class="w-full rounded-md border border-zinc-300 px-3 py-2 text-sm font-semibold">บันทึกการต่อสัญญา</button>
            </form>
        </section>
    </div>
@endsection
