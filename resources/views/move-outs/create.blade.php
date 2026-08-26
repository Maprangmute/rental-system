@extends('layouts.app')

@section('title', 'ย้ายออก')
@section('subtitle', $contract->contract_number.' · ห้อง '.$contract->room->room_number.' · '.$contract->tenant->full_name)

@section('content')
    <form method="POST" action="{{ route('move-outs.store', $contract) }}" class="space-y-5">
        @csrf
        <section class="rounded-md border border-zinc-200 bg-white p-5">
            <h2 class="mb-4 font-semibold">มิเตอร์สุดท้าย</h2>
            <div class="grid gap-4 lg:grid-cols-3">
                <label class="block"><span class="text-sm font-medium text-zinc-700">วันที่ย้ายออก</span><x-thai-date-input name="move_out_date" :value="old('move_out_date', now()->toDateString())" required /></label>
                <label class="block"><span class="text-sm font-medium text-zinc-700">เลขมิเตอร์ไฟสุดท้าย</span><input name="final_electricity_current" type="number" step="0.01" min="0" value="{{ old('final_electricity_current') }}"></label>
                <label class="block"><span class="text-sm font-medium text-zinc-700">เลขมิเตอร์น้ำสุดท้าย</span><input name="final_water_current" type="number" step="0.01" min="0" value="{{ old('final_water_current') }}"></label>
            </div>
        </section>

        <section class="rounded-md border border-zinc-200 bg-white p-5">
            <h2 class="mb-4 font-semibold">รายการความเสียหาย</h2>
            <div class="grid gap-3">
                @for ($i = 0; $i < 5; $i++)
                    <div class="grid gap-3 lg:grid-cols-5">
                        <input name="damage_items[{{ $i }}][description]" placeholder="รายละเอียด" class="lg:col-span-3">
                        <input name="damage_items[{{ $i }}][quantity]" type="number" step="0.01" min="0" value="1" placeholder="จำนวน">
                        <input name="damage_items[{{ $i }}][unit_price]" type="number" step="0.01" min="0" placeholder="ราคาต่อหน่วย">
                    </div>
                @endfor
            </div>
        </section>

        <section class="rounded-md border border-zinc-200 bg-white p-5">
            <label class="block"><span class="text-sm font-medium text-zinc-700">หมายเหตุ</span><textarea name="notes" rows="3"></textarea></label>
        </section>

        <div class="sticky bottom-0 flex justify-end gap-2 border-t border-zinc-200 bg-zinc-50/95 py-4">
            <a href="{{ route('contracts.show', $contract) }}" class="rounded-md border border-zinc-300 bg-white px-3 py-2 text-sm font-semibold">ยกเลิก</a>
            <button class="rounded-md bg-zinc-950 px-4 py-2 text-sm font-semibold text-white">ยืนยันย้ายออกและสรุปเงินประกัน</button>
        </div>
    </form>
@endsection
