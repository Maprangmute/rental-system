@extends('layouts.app')

@section('title', 'สัญญา')

@section('content')
    <div class="overflow-hidden rounded-md border border-zinc-200 bg-white">
        <table class="min-w-full divide-y divide-zinc-200 text-sm">
            <thead class="bg-zinc-50 text-left text-xs font-semibold uppercase text-zinc-500">
                <tr><th class="px-4 py-3">เลขสัญญา</th><th class="px-4 py-3">ห้อง</th><th class="px-4 py-3">ผู้เช่า</th><th class="px-4 py-3">ประเภท</th><th class="px-4 py-3">สถานะ</th><th></th></tr>
            </thead>
            <tbody class="divide-y divide-zinc-100">
                @forelse ($contracts as $contract)
                    <tr>
                        <td class="px-4 py-3 font-semibold">{{ $contract->contract_number }}</td>
                        <td class="px-4 py-3">{{ $contract->room->room_number }}</td>
                        <td class="px-4 py-3">{{ $contract->tenant->full_name }}</td>
                        <td class="px-4 py-3">{{ \App\Support\ThaiLabel::enum($contract->rental_type) }}</td>
                        <td class="px-4 py-3">{{ \App\Support\ThaiLabel::enum($contract->status) }}</td>
                        <td class="px-4 py-3 text-right"><a href="{{ route('contracts.show', $contract) }}" class="font-semibold hover:underline">เปิดดู</a></td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="px-4 py-8 text-center text-zinc-500">ยังไม่มีสัญญา</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-4">{{ $contracts->links() }}</div>
@endsection
