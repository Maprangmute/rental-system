@extends('layouts.app')

@section('title', 'ห้องเช่า')

@section('actions')
    <a href="{{ route('rooms.create') }}" class="rounded-md bg-zinc-950 px-3 py-2 text-sm font-semibold text-white hover:bg-zinc-800">เพิ่มห้อง</a>
@endsection

@section('content')
    <div class="overflow-hidden rounded-md border border-zinc-200 bg-white">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-zinc-200 text-sm">
                <thead class="bg-zinc-50 text-left text-xs font-semibold uppercase tracking-wide text-zinc-500">
                    <tr>
                        <th class="px-4 py-3">ห้อง</th>
                        <th class="px-4 py-3">ทรัพย์สิน</th>
                        <th class="px-4 py-3">ผู้เช่า</th>
                        <th class="px-4 py-3">สถานะห้อง</th>
                        <th class="px-4 py-3 text-right">รายเดือน</th>
                        <th class="px-4 py-3"></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-zinc-100">
                    @forelse ($rooms as $room)
                        <tr>
                            <td class="px-4 py-3 font-semibold">{{ $room->room_number }}</td>
                            <td class="px-4 py-3 text-zinc-600">{{ $room->property->name }}</td>
                            <td class="px-4 py-3 text-zinc-600">{{ $room->activeContract?->tenant?->full_name ?? '-' }}</td>
                            <td class="px-4 py-3"><span class="rounded-full bg-zinc-100 px-2 py-1 text-xs font-semibold">{{ \App\Support\ThaiLabel::enum($room->status) }}</span></td>
                            <td class="px-4 py-3 text-right">{{ number_format($room->default_monthly_rate, 2) }}</td>
                            <td class="px-4 py-3 text-right"><a class="font-semibold text-zinc-900 hover:underline" href="{{ route('rooms.show', $room) }}">เปิดดู</a></td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="px-4 py-8 text-center text-zinc-500">ยังไม่มีห้อง</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
    <div class="mt-4">{{ $rooms->links() }}</div>
@endsection
