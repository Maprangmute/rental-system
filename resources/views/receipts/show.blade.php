@extends('layouts.app')

@section('title', $receipt->receipt_number)
@section('subtitle', 'ใบเสร็จรับเงิน')

@section('actions')
    <a href="{{ route('receipts.pdf', $receipt) }}" class="rounded-md bg-zinc-950 px-3 py-2 text-sm font-semibold text-white">ดาวน์โหลด PDF</a>
@endsection

@section('content')
    <section class="rounded-md border border-zinc-200 bg-white p-5">
        <dl class="grid gap-3 text-sm sm:grid-cols-2">
            <div><dt class="text-zinc-500">ผู้เช่า</dt><dd class="font-semibold">{{ $receipt->tenant->full_name }}</dd></div>
            <div><dt class="text-zinc-500">วันที่</dt><dd>{{ \App\Support\ThaiDate::date($receipt->issue_date) }}</dd></div>
            <div><dt class="text-zinc-500">วิธีชำระ</dt><dd>{{ \App\Support\ThaiLabel::enum($receipt->payment_method) }}</dd></div>
            <div><dt class="text-zinc-500">ยอดรับ</dt><dd class="text-lg font-semibold">{{ number_format($receipt->amount, 2) }}</dd></div>
        </dl>
    </section>
@endsection
