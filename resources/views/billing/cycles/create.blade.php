@extends('layouts.app')

@section('title', 'สร้างรอบบิล')

@section('content')
    <form method="POST" action="{{ route('billing-cycles.store') }}" class="rounded-md border border-zinc-200 bg-white p-5">
        @csrf
        <div class="grid gap-4 lg:grid-cols-2">
            <label class="block"><span class="text-sm font-medium text-zinc-700">ทรัพย์สิน</span><select name="property_id" class="mt-1 w-full rounded-md border-zinc-300 text-sm" required>@foreach ($properties as $property)<option value="{{ $property->id }}">{{ $property->name }}</option>@endforeach</select></label>
            <label class="block"><span class="text-sm font-medium text-zinc-700">ชื่อรอบบิล</span><input name="cycle_name" value="{{ old('cycle_name', 'กันยายน 2026') }}" class="mt-1 w-full rounded-md border-zinc-300 text-sm" required></label>
            <label class="block"><span class="text-sm font-medium text-zinc-700">วันที่เริ่มรอบ</span><x-thai-date-input name="period_start" :value="old('period_start', '2026-09-01')" required /></label>
            <label class="block"><span class="text-sm font-medium text-zinc-700">วันที่สิ้นสุดรอบ</span><x-thai-date-input name="period_end" :value="old('period_end', '2026-09-30')" required /></label>
            <label class="block"><span class="text-sm font-medium text-zinc-700">กำหนดจดมิเตอร์</span><x-thai-date-input name="meter_due_date" :value="old('meter_due_date')" /></label>
            <label class="block"><span class="text-sm font-medium text-zinc-700">วันที่ออกใบแจ้งหนี้</span><x-thai-date-input name="invoice_issue_date" :value="old('invoice_issue_date')" /></label>
        </div>
        <div class="mt-6 flex justify-end gap-2 border-t border-zinc-200 pt-4">
            <a href="{{ route('billing-cycles.index') }}" class="rounded-md border border-zinc-300 px-3 py-2 text-sm font-semibold">ยกเลิก</a>
            <button class="rounded-md bg-zinc-950 px-3 py-2 text-sm font-semibold text-white">สร้างรอบบิล</button>
        </div>
    </form>
@endsection
