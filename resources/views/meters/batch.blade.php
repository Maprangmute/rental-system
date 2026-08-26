@extends('layouts.app')

@section('title', 'จดมิเตอร์หลายห้อง')
@section('subtitle', 'เลขก่อนหน้าแก้ไม่ได้ ระบบจะคำนวณหน่วยใช้และยอดเงินใหม่ฝั่งเซิร์ฟเวอร์เมื่อบันทึก')

@section('content')
    @if (session('batch_errors'))
        <div class="mb-5 rounded-md border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-900">
            @foreach (session('batch_errors') as $error)
                <div>{{ $error }}</div>
            @endforeach
        </div>
    @endif

    <form method="GET" action="{{ route('meters.batch') }}" class="mb-4 rounded-md border border-zinc-200 bg-white p-4">
        <label class="block max-w-xl">
            <span class="text-sm font-medium text-zinc-700">รอบบิล</span>
            <select name="billing_cycle_id" class="mt-1 w-full rounded-md border-zinc-300 text-sm" onchange="this.form.submit()">
                @foreach ($cycles as $availableCycle)
                    <option value="{{ $availableCycle->id }}" @selected($cycle?->id === $availableCycle->id)>{{ $availableCycle->cycle_name }} · {{ $availableCycle->property->name }}</option>
                @endforeach
            </select>
        </label>
    </form>

    @if (! $cycle)
        <div class="rounded-md border border-zinc-200 bg-white p-8 text-center text-sm text-zinc-500">กรุณาสร้างรอบบิลก่อน</div>
    @else
        <form method="POST" action="{{ route('meters.batch.store') }}" enctype="multipart/form-data" class="space-y-4">
            @csrf
            <input type="hidden" name="billing_cycle_id" value="{{ $cycle->id }}">
            <div class="overflow-hidden rounded-md border border-zinc-200 bg-white">
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-zinc-200 text-sm">
                        <thead class="bg-zinc-50 text-left text-xs font-semibold uppercase text-zinc-500">
                            <tr>
                                <th class="px-3 py-3">ห้อง</th><th class="px-3 py-3">ผู้เช่า</th>
                                <th class="px-3 py-3">ไฟก่อนหน้า</th><th class="px-3 py-3">ไฟปัจจุบัน</th><th class="px-3 py-3">หน่วยไฟ</th>
                                <th class="px-3 py-3">รูปมิเตอร์ไฟ</th><th class="px-3 py-3">น้ำก่อนหน้า</th><th class="px-3 py-3">น้ำปัจจุบัน</th><th class="px-3 py-3">หน่วยน้ำ</th><th class="px-3 py-3">รูปมิเตอร์น้ำ</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-zinc-100">
                            @foreach ($contracts as $contract)
                                @php
                                    $electricPrevious = $previous[$contract->id]['electricity']?->current_reading ?? null;
                                    $waterPrevious = $previous[$contract->id]['water']?->current_reading ?? null;
                                @endphp
                                <tr x-data="{ ep: {{ $electricPrevious ?? 0 }}, ec: '', wp: {{ $waterPrevious ?? 0 }}, wc: '' }">
                                    <td class="sticky left-0 bg-white px-3 py-3 font-semibold">{{ $contract->room->room_number }}<input type="hidden" name="readings[{{ $contract->id }}][contract_id]" value="{{ $contract->id }}"></td>
                                    <td class="px-3 py-3 text-zinc-600">{{ $contract->tenant->full_name }}</td>
                                    <td class="px-3 py-3">{{ $electricPrevious ?? 'ไม่มีข้อมูล' }}</td>
                                    <td class="px-3 py-3"><input x-model="ec" type="number" step="0.01" min="0" name="readings[{{ $contract->id }}][electricity][current_reading]" class="w-28 rounded-md border-zinc-300 text-sm" :class="ec !== '' && Number(ec) < ep ? 'border-red-500 bg-red-50' : ''"></td>
                                    <td class="px-3 py-3 font-medium" x-text="ec === '' ? '-' : (Number(ec) - ep).toFixed(2)"></td>
                                    <td class="px-3 py-3"><input type="file" accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp" name="readings[{{ $contract->id }}][electricity][meter_photo]" class="w-32 text-xs"></td>
                                    <td class="px-3 py-3">{{ $waterPrevious ?? 'ไม่มีข้อมูล' }}</td>
                                    <td class="px-3 py-3"><input x-model="wc" type="number" step="0.01" min="0" name="readings[{{ $contract->id }}][water][current_reading]" class="w-28 rounded-md border-zinc-300 text-sm" :class="wc !== '' && Number(wc) < wp ? 'border-red-500 bg-red-50' : ''"></td>
                                    <td class="px-3 py-3 font-medium" x-text="wc === '' ? '-' : (Number(wc) - wp).toFixed(2)"></td>
                                    <td class="px-3 py-3"><input type="file" accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp" name="readings[{{ $contract->id }}][water][meter_photo]" class="w-32 text-xs"></td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
            <div class="sticky bottom-0 flex justify-end gap-2 border-t border-zinc-200 bg-zinc-50/95 py-4">
                <a href="{{ route('billing.review.show', $cycle) }}" class="rounded-md border border-zinc-300 bg-white px-3 py-2 text-sm font-semibold">ตรวจบิล</a>
                <button class="rounded-md bg-zinc-950 px-4 py-2 text-sm font-semibold text-white">บันทึกทั้งหมด</button>
            </div>
        </form>
    @endif
@endsection
