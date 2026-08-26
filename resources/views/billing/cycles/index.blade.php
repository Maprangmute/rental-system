@extends('layouts.app')

@section('title', 'รอบบิล')

@section('actions')
    <a href="{{ route('billing-cycles.create') }}" class="rounded-md bg-zinc-950 px-3 py-2 text-sm font-semibold text-white">สร้างรอบบิล</a>
@endsection

@section('content')
    <div class="overflow-hidden rounded-md border border-zinc-200 bg-white">
        <table class="min-w-full divide-y divide-zinc-200 text-sm">
            <thead class="bg-zinc-50 text-left text-xs font-semibold uppercase text-zinc-500">
                <tr><th class="px-4 py-3">รอบบิล</th><th class="px-4 py-3">ทรัพย์สิน</th><th class="px-4 py-3">ช่วงวันที่</th><th class="px-4 py-3">สถานะ</th><th></th></tr>
            </thead>
            <tbody class="divide-y divide-zinc-100">
                @forelse ($cycles as $cycle)
                    <tr>
                        <td class="px-4 py-3 font-semibold">{{ $cycle->cycle_name }}</td>
                        <td class="px-4 py-3">{{ $cycle->property->name }}</td>
                        <td class="px-4 py-3">{{ \App\Support\ThaiDate::date($cycle->period_start) }} - {{ \App\Support\ThaiDate::date($cycle->period_end) }}</td>
                        <td class="px-4 py-3"><span class="rounded-full bg-zinc-100 px-2 py-1 text-xs font-semibold">{{ \App\Support\ThaiLabel::enum($cycle->status) }}</span></td>
                        <td class="px-4 py-3 text-right"><a class="font-semibold hover:underline" href="{{ route('billing.review.show', $cycle) }}">ตรวจบิล</a></td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="px-4 py-8 text-center text-zinc-500">ยังไม่มีรอบบิล</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-4">{{ $cycles->links() }}</div>
@endsection
