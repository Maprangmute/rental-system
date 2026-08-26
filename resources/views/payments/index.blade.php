@extends('layouts.app')

@section('title', 'รับชำระเงิน')
@section('subtitle', 'บันทึกเงินสด โอนธนาคาร PromptPay และดูประวัติการชำระเงิน')

@section('actions')
    <a href="{{ route('payments.verify') }}" class="rounded-md border border-zinc-300 px-3 py-2 text-sm font-semibold">ตรวจสลิป</a>
@endsection

@section('content')
    <section class="mb-6 rounded-md border border-zinc-200 bg-white p-5">
        <h2 class="mb-4 font-semibold">บันทึกการชำระเงิน</h2>
        <form method="POST" action="{{ route('payments.store') }}" class="grid gap-3 lg:grid-cols-6">
            @csrf
            <select name="invoice_id" class="rounded-md border-zinc-300 text-sm lg:col-span-2" required>
                <option value="">เลือกใบแจ้งหนี้</option>
                @foreach ($openInvoices as $invoice)
                    <option value="{{ $invoice->id }}">{{ $invoice->invoice_number }} · ห้อง {{ $invoice->room->room_number }} · ค้าง {{ number_format($invoice->outstanding_amount, 2) }}</option>
                @endforeach
            </select>
            <x-thai-date-input name="payment_date" :value="old('payment_date', now()->toDateString())" required class="rounded-md border-zinc-300 text-sm" />
            <input type="number" step="0.01" min="0.01" name="amount" placeholder="ยอดชำระ" class="rounded-md border-zinc-300 text-sm" required>
            <select name="payment_method" class="rounded-md border-zinc-300 text-sm" required>
                <option value="CASH">เงินสด</option>
                <option value="BANK_TRANSFER">โอนธนาคาร</option>
                <option value="PROMPTPAY">PromptPay</option>
                <option value="OTHER">อื่น ๆ</option>
            </select>
            <button class="rounded-md bg-zinc-950 px-3 py-2 text-sm font-semibold text-white">บันทึก</button>
        </form>
    </section>

    <div class="overflow-hidden rounded-md border border-zinc-200 bg-white">
        <table class="min-w-full divide-y divide-zinc-200 text-sm">
            <thead class="bg-zinc-50 text-left text-xs font-semibold uppercase text-zinc-500">
                <tr><th class="px-4 py-3">เลขที่</th><th class="px-4 py-3">ผู้เช่า</th><th class="px-4 py-3">วันที่</th><th class="px-4 py-3 text-right">ยอด</th><th class="px-4 py-3">สถานะ</th><th class="px-4 py-3">ใบเสร็จ</th></tr>
            </thead>
            <tbody class="divide-y divide-zinc-100">
                @forelse ($payments as $payment)
                    <tr>
                        <td class="px-4 py-3 font-semibold">{{ $payment->payment_number }}</td>
                        <td class="px-4 py-3">{{ $payment->tenant->full_name }}</td>
                        <td class="px-4 py-3">{{ \App\Support\ThaiDate::date($payment->payment_date) }}</td>
                        <td class="px-4 py-3 text-right">{{ number_format($payment->amount, 2) }}</td>
                        <td class="px-4 py-3">{{ \App\Support\ThaiLabel::enum($payment->status) }}</td>
                        <td class="px-4 py-3">@if($payment->receipt)<a class="font-semibold hover:underline" href="{{ route('receipts.show', $payment->receipt) }}">{{ $payment->receipt->receipt_number }}</a>@endif</td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="px-4 py-8 text-center text-zinc-500">ยังไม่มีรายการชำระเงิน</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-4">{{ $payments->links() }}</div>
@endsection
