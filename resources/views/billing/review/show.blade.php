@extends('layouts.app')

@section('title', 'ตรวจร่างบิล')
@section('subtitle', $billingCycle->cycle_name.' · '.\App\Support\ThaiDate::date($billingCycle->period_start).' - '.\App\Support\ThaiDate::date($billingCycle->period_end))

@section('actions')
    <a href="{{ route('meters.batch', ['billing_cycle_id' => $billingCycle->id]) }}" class="rounded-md border border-zinc-300 px-3 py-2 text-sm font-semibold">จดมิเตอร์</a>
    <form method="POST" action="{{ route('billing.review.generate', $billingCycle) }}">@csrf<button class="rounded-md bg-zinc-950 px-3 py-2 text-sm font-semibold text-white">สร้างร่างบิล</button></form>
@endsection

@section('content')
    <div>
        <div class="overflow-hidden rounded-md border border-zinc-200 bg-white">
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-zinc-200 text-sm">
                    <thead class="bg-zinc-50 text-left text-xs font-semibold uppercase text-zinc-500">
                        <tr>
                            <th class="px-3 py-3"><input type="checkbox" class="rounded border-zinc-300" onclick="document.querySelectorAll('[data-ready-draft]').forEach((input) => input.checked = this.checked)"></th><th class="px-3 py-3">ห้อง</th><th class="px-3 py-3">ผู้เช่า</th>
                            <th class="px-3 py-3 text-right">ค่าเช่า</th><th class="px-3 py-3 text-right">ค่าไฟ</th><th class="px-3 py-3 text-right">ค่าน้ำ</th>
                            <th class="px-3 py-3 text-right">ค่าใช้จ่ายเพิ่ม</th><th class="px-3 py-3 text-right">ส่วนลด</th><th class="px-3 py-3 text-right">รวม</th>
                            <th class="px-3 py-3">คำเตือน</th><th class="px-3 py-3">สถานะ</th><th class="px-3 py-3"></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-zinc-100">
                        @forelse ($billingCycle->drafts->sortBy('room.room_number') as $draft)
                            <tr>
                                <td class="px-3 py-3">@if ($draft->status->value === 'READY')<input data-ready-draft form="confirm-ready-drafts" type="checkbox" name="draft_ids[]" value="{{ $draft->id }}" class="rounded border-zinc-300">@endif</td>
                                <td class="px-3 py-3 font-semibold">{{ $draft->room->room_number }}</td>
                                <td class="px-3 py-3">{{ $draft->tenant->full_name }}</td>
                                <td class="px-3 py-3 text-right">{{ number_format($draft->rent_amount, 2) }}</td>
                                <td class="px-3 py-3 text-right">{{ number_format($draft->electricity_amount, 2) }}</td>
                                <td class="px-3 py-3 text-right">{{ number_format($draft->water_amount, 2) }}</td>
                                <td class="px-3 py-3 text-right">{{ number_format($draft->additional_amount, 2) }}</td>
                                <td class="px-3 py-3 text-right">{{ number_format($draft->discount_amount, 2) }}</td>
                                <td class="px-3 py-3 text-right font-semibold">{{ number_format($draft->total, 2) }}</td>
                                <td class="max-w-64 px-3 py-3 text-xs text-amber-700">{{ $draft->warning_message }}</td>
                                <td class="px-3 py-3"><span class="rounded-full bg-zinc-100 px-2 py-1 text-xs font-semibold">{{ \App\Support\ThaiLabel::enum($draft->status) }}</span></td>
                                <td class="px-3 py-3 text-right">
                                    @if ($draft->invoice)
                                        <a href="{{ route('invoices.show', $draft->invoice) }}" class="font-semibold hover:underline">ใบแจ้งหนี้</a>
                                    @else
                                        <button form="recalc-{{ $draft->id }}" class="font-semibold hover:underline">คำนวณใหม่</button>
                                    @endif
                                </td>
                            </tr>
                            <tr class="bg-zinc-50">
                                <td></td>
                                <td colspan="11" class="px-3 py-3">
                                    <form method="POST" action="{{ route('billing-drafts.items.store', $draft) }}" class="grid gap-2 md:grid-cols-6">
                                        @csrf
                                        <select name="type" class="rounded-md border-zinc-300 text-sm"><option value="OTHER">อื่น ๆ</option><option value="PARKING">ที่จอดรถ</option><option value="INTERNET">อินเทอร์เน็ต</option><option value="CLEANING">ทำความสะอาด</option><option value="DISCOUNT">ส่วนลด</option><option value="ADJUSTMENT">ปรับยอด</option></select>
                                        <input name="description" placeholder="รายละเอียด" class="rounded-md border-zinc-300 text-sm md:col-span-2">
                                        <input name="quantity" type="number" step="0.01" min="0.01" value="1" class="rounded-md border-zinc-300 text-sm">
                                        <input name="unit_price" type="number" step="0.01" min="0" placeholder="จำนวนเงิน" class="rounded-md border-zinc-300 text-sm">
                                        <button class="rounded-md border border-zinc-300 bg-white px-3 py-2 text-sm font-semibold">เพิ่มรายการ</button>
                                    </form>
                                    <form id="recalc-{{ $draft->id }}" method="POST" action="{{ route('billing-drafts.recalculate', $draft) }}" class="hidden">@csrf</form>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="12" class="px-4 py-8 text-center text-zinc-500">ยังไม่มีร่างบิล กรุณาสร้างร่างหลังจดมิเตอร์</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
        <form id="confirm-ready-drafts" method="POST" action="{{ route('billing.confirm') }}" class="sticky bottom-0 mt-4 flex flex-wrap items-center justify-end gap-3 border-t border-zinc-200 bg-zinc-50/95 py-4">
            @csrf
            <label class="flex items-center gap-2 text-sm font-medium text-zinc-700"><input type="checkbox" name="send_line" value="1"> ส่ง LINE หลังออกใบแจ้งหนี้</label>
            <button class="rounded-md bg-zinc-950 px-4 py-2 text-sm font-semibold text-white">ยืนยันร่างบิลที่เลือก</button>
        </form>
    </div>
@endsection
