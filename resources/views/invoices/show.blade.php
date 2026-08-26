@extends('layouts.app')

@section('title', $invoice->invoice_number)
@section('subtitle', 'ห้อง '.$invoice->room->room_number.' · '.$invoice->tenant->full_name)

@section('actions')
    <a href="{{ route('invoices.print', $invoice) }}" class="rounded-md border border-zinc-300 px-3 py-2 text-sm font-semibold">พิมพ์</a>
    <a href="{{ route('invoices.pdf', $invoice) }}" class="rounded-md bg-zinc-950 px-3 py-2 text-sm font-semibold text-white">ดาวน์โหลด PDF</a>
@endsection

@section('content')
    <div class="grid gap-4 lg:grid-cols-3">
        <section class="rounded-md border border-zinc-200 bg-white p-5 lg:col-span-2">
            <div class="mb-5 grid gap-3 text-sm md:grid-cols-3">
                <div><div class="text-zinc-500">รอบบิล</div><div class="font-semibold">{{ \App\Support\ThaiDate::date($invoice->period_start) }} - {{ \App\Support\ThaiDate::date($invoice->period_end) }}</div></div>
                <div><div class="text-zinc-500">วันที่ออก</div><div class="font-semibold">{{ \App\Support\ThaiDate::date($invoice->issue_date) }}</div></div>
                <div><div class="text-zinc-500">ครบกำหนด</div><div class="font-semibold">{{ \App\Support\ThaiDate::date($invoice->due_date) }}</div></div>
            </div>
            <table class="min-w-full divide-y divide-zinc-200 text-sm">
                <thead class="bg-zinc-50 text-left text-xs font-semibold uppercase text-zinc-500"><tr><th class="px-3 py-3">รายการ</th><th class="px-3 py-3 text-right">จำนวน</th><th class="px-3 py-3 text-right">ราคาต่อหน่วย</th><th class="px-3 py-3 text-right">ยอดเงิน</th></tr></thead>
                <tbody class="divide-y divide-zinc-100">
                    @foreach ($invoice->items as $item)
                        <tr><td class="px-3 py-3">{{ $item->description }}</td><td class="px-3 py-3 text-right">{{ number_format($item->quantity, 2) }}</td><td class="px-3 py-3 text-right">{{ number_format($item->unit_price, 2) }}</td><td class="px-3 py-3 text-right">{{ number_format($item->amount, 2) }}</td></tr>
                    @endforeach
                </tbody>
            </table>
            <div class="mt-5 flex justify-end">
                <dl class="w-full max-w-sm space-y-2 text-sm">
                    <div class="flex justify-between"><dt>ยอดก่อนส่วนลด</dt><dd>{{ number_format($invoice->subtotal, 2) }}</dd></div>
                    <div class="flex justify-between"><dt>ส่วนลด</dt><dd>{{ number_format($invoice->discount, 2) }}</dd></div>
                    <div class="flex justify-between border-t border-zinc-200 pt-2 text-lg font-semibold"><dt>ยอดรวม</dt><dd>{{ number_format($invoice->total, 2) }}</dd></div>
                    <div class="flex justify-between"><dt>ค้างชำระ</dt><dd>{{ number_format($invoice->outstanding_amount, 2) }}</dd></div>
                </dl>
            </div>
        </section>
        <section class="rounded-md border border-zinc-200 bg-white p-5">
            <h2 class="mb-3 font-semibold">สถานะ</h2>
            <div class="rounded-full bg-zinc-100 px-3 py-2 text-center text-sm font-semibold">{{ \App\Support\ThaiLabel::enum($invoice->status) }}</div>
            @if($invoice->publicTokens->first())
                <a href="{{ route('public.bill.show', $invoice->publicTokens->first()->token) }}" class="mt-4 block rounded-md border border-zinc-300 px-3 py-2 text-center text-sm font-semibold">หน้าชำระเงินผู้เช่า</a>
            @endif
            @if ($invoice->status->value !== 'VOID')
                <form method="POST" action="{{ route('invoices.void', $invoice) }}" class="mt-5 space-y-3">
                    @csrf
                    <textarea name="void_reason" rows="3" placeholder="เหตุผลการยกเลิกใบแจ้งหนี้" class="w-full rounded-md border-zinc-300 text-sm" required></textarea>
                    <button class="w-full rounded-md border border-red-300 px-3 py-2 text-sm font-semibold text-red-700">ยกเลิกใบแจ้งหนี้</button>
                </form>
            @else
                <p class="mt-3 text-sm text-zinc-500">{{ $invoice->void_reason }}</p>
            @endif
        </section>
    </div>
@endsection
