@extends('layouts.app')

@section('title', 'ซ่อมบำรุง')

@section('content')
    <section class="mb-6 rounded-md border border-zinc-200 bg-white p-5">
        <h2 class="mb-4 font-semibold">แจ้งงานซ่อม</h2>
        <form method="POST" action="{{ route('maintenance.store') }}" class="grid gap-3 lg:grid-cols-5">
            @csrf
            <select name="room_id" required><option value="">เลือกห้อง</option>@foreach ($rooms as $room)<option value="{{ $room->id }}">{{ $room->room_number }}</option>@endforeach</select>
            <input name="category" placeholder="ประเภทงาน" required>
            <x-thai-date-input name="reported_date" :value="old('reported_date', now()->toDateString())" required />
            <input name="estimated_cost" type="number" step="0.01" min="0" placeholder="ประมาณการค่าใช้จ่าย">
            <button class="rounded-md bg-zinc-950 px-3 py-2 text-sm font-semibold text-white">สร้างงาน</button>
            <textarea name="description" rows="2" placeholder="รายละเอียด" class="lg:col-span-5" required></textarea>
        </form>
    </section>

    <div class="overflow-hidden rounded-md border border-zinc-200 bg-white">
        <table class="min-w-full divide-y divide-zinc-200 text-sm">
            <thead class="bg-zinc-50 text-left text-xs font-semibold uppercase text-zinc-500"><tr><th class="px-4 py-3">ห้อง</th><th class="px-4 py-3">ประเภท</th><th class="px-4 py-3">วันที่แจ้ง</th><th class="px-4 py-3">สถานะ</th><th class="px-4 py-3">อัปเดต</th></tr></thead>
            <tbody class="divide-y divide-zinc-100">
                @forelse ($requests as $request)
                    <tr>
                        <td class="px-4 py-3 font-semibold">{{ $request->room->room_number }}</td>
                        <td class="px-4 py-3">{{ $request->category }}<div class="text-xs text-zinc-500">{{ $request->description }}</div></td>
                        <td class="px-4 py-3">{{ \App\Support\ThaiDate::date($request->reported_date) }}</td>
                        <td class="px-4 py-3">{{ \App\Support\ThaiLabel::enum($request->status) }}</td>
                        <td class="px-4 py-3">
                            <form method="POST" action="{{ route('maintenance.update', $request) }}" class="flex gap-2">
                                @csrf @method('PATCH')
                                <select name="status" class="w-40">@foreach ($statuses as $status)<option value="{{ $status->value }}" @selected($request->status === $status)>{{ \App\Support\ThaiLabel::enum($status) }}</option>@endforeach</select>
                                <input name="actual_cost" type="number" step="0.01" min="0" value="{{ $request->actual_cost }}" class="w-32" placeholder="จ่ายจริง">
                                <button class="rounded-md border border-zinc-300 px-3 py-2 text-sm font-semibold">บันทึก</button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="px-4 py-8 text-center text-zinc-500">ยังไม่มีงานซ่อม</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-4">{{ $requests->links() }}</div>
@endsection
