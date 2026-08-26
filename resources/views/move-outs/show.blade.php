@extends('layouts.app')

@section('title', 'สรุปย้ายออก')
@section('subtitle', $moveOutSettlement->contract->contract_number.' · ห้อง '.$moveOutSettlement->room->room_number)

@section('content')
    <div class="grid gap-4 lg:grid-cols-3">
        <section class="rounded-md border border-zinc-200 bg-white p-5 lg:col-span-2">
            <h2 class="mb-4 font-semibold">Final Settlement</h2>
            <dl class="grid gap-3 text-sm sm:grid-cols-2">
                <div><dt class="text-zinc-500">วันที่ย้ายออก</dt><dd>{{ \App\Support\ThaiDate::date($moveOutSettlement->move_out_date) }}</dd></div>
                <div><dt class="text-zinc-500">สถานะ</dt><dd>{{ \App\Support\ThaiLabel::enum($moveOutSettlement->status) }}</dd></div>
                <div><dt class="text-zinc-500">ค่าไฟสุดท้าย</dt><dd>{{ number_format($moveOutSettlement->final_electricity_amount, 2) }}</dd></div>
                <div><dt class="text-zinc-500">ค่าน้ำสุดท้าย</dt><dd>{{ number_format($moveOutSettlement->final_water_amount, 2) }}</dd></div>
                <div><dt class="text-zinc-500">ค่าเสียหาย</dt><dd>{{ number_format($moveOutSettlement->damage_amount, 2) }}</dd></div>
                <div><dt class="text-zinc-500">ยอดค้างเดิม</dt><dd>{{ number_format($moveOutSettlement->outstanding_amount, 2) }}</dd></div>
                <div><dt class="text-zinc-500">หักเงินประกันรวม</dt><dd class="font-semibold">{{ number_format($moveOutSettlement->total_deduction, 2) }}</dd></div>
                <div><dt class="text-zinc-500">คืนเงินประกัน</dt><dd class="font-semibold">{{ number_format($moveOutSettlement->refund_amount, 2) }}</dd></div>
                <div><dt class="text-zinc-500">ผู้เช่าต้องจ่ายเพิ่ม</dt><dd class="font-semibold">{{ number_format($moveOutSettlement->tenant_pay_amount, 2) }}</dd></div>
            </dl>
        </section>
        <section class="rounded-md border border-zinc-200 bg-white p-5">
            <h2 class="mb-4 font-semibold">ทำความสะอาด</h2>
            <p class="mb-4 text-sm text-zinc-600">เมื่อทำความสะอาดเสร็จ ระบบจะเปลี่ยนสถานะห้องเป็นว่าง</p>
            <form method="POST" action="{{ route('move-outs.cleaning-complete', $moveOutSettlement) }}">
                @csrf
                <button class="w-full rounded-md bg-zinc-950 px-3 py-2 text-sm font-semibold text-white">ยืนยันทำความสะอาดเสร็จ</button>
            </form>
        </section>
    </div>
@endsection
