@extends('layouts.app')

@section('title', 'รายจ่าย')

@section('content')
    <section class="mb-6 rounded-md border border-zinc-200 bg-white p-5">
        <h2 class="mb-4 font-semibold">บันทึกรายจ่าย</h2>
        <form method="POST" action="{{ route('expenses.store') }}" class="grid gap-3 lg:grid-cols-6">
            @csrf
            <select name="property_id"><option value="">เลือกทรัพย์สิน</option>@foreach ($properties as $property)<option value="{{ $property->id }}">{{ $property->name }}</option>@endforeach</select>
            <select name="room_id"><option value="">เลือกห้อง ถ้ามี</option>@foreach ($rooms as $room)<option value="{{ $room->id }}">{{ $room->room_number }}</option>@endforeach</select>
            <input name="category" placeholder="หมวดรายจ่าย" required>
            <x-thai-date-input name="expense_date" :value="old('expense_date', now()->toDateString())" required />
            <input name="amount" type="number" step="0.01" min="0" placeholder="ยอดเงิน" required>
            <button class="rounded-md bg-zinc-950 px-3 py-2 text-sm font-semibold text-white">บันทึก</button>
            <textarea name="description" rows="2" placeholder="รายละเอียด" class="lg:col-span-6" required></textarea>
        </form>
    </section>

    <div class="overflow-hidden rounded-md border border-zinc-200 bg-white">
        <table class="min-w-full divide-y divide-zinc-200 text-sm">
            <thead class="bg-zinc-50 text-left text-xs font-semibold uppercase text-zinc-500"><tr><th class="px-4 py-3">วันที่</th><th class="px-4 py-3">หมวด</th><th class="px-4 py-3">ห้อง</th><th class="px-4 py-3">รายละเอียด</th><th class="px-4 py-3 text-right">ยอดเงิน</th></tr></thead>
            <tbody class="divide-y divide-zinc-100">
                @forelse ($expenses as $expense)
                    <tr>
                        <td class="px-4 py-3">{{ \App\Support\ThaiDate::date($expense->expense_date) }}</td>
                        <td class="px-4 py-3">{{ $expense->category }}</td>
                        <td class="px-4 py-3">{{ $expense->room?->room_number ?? '-' }}</td>
                        <td class="px-4 py-3">{{ $expense->description }}</td>
                        <td class="px-4 py-3 text-right">{{ number_format($expense->amount, 2) }}</td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="px-4 py-8 text-center text-zinc-500">ยังไม่มีรายจ่าย</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-4">{{ $expenses->links() }}</div>
@endsection
