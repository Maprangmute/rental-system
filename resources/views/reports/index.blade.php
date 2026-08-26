@extends('layouts.app')

@section('title', 'รายงาน')

@section('actions')
    <a href="{{ route('expenses.index') }}" class="rounded-md border border-zinc-300 px-3 py-2 text-sm font-semibold">รายจ่าย</a>
@endsection

@section('content')
    <div class="grid gap-4 lg:grid-cols-4">
        @foreach ([
            'รายได้คาดว่าจะได้รับ' => $expectedRevenue,
            'รับชำระแล้ว' => $collectedRevenue,
            'ค้างชำระ' => $outstanding,
            'เงินประกันคงถืออยู่' => $depositHeld,
        ] as $label => $value)
            <div class="rounded-md border border-zinc-200 bg-white p-4">
                <div class="text-sm text-zinc-500">{{ $label }}</div>
                <div class="mt-2 text-xl font-semibold">{{ number_format((float) $value, 2) }}</div>
            </div>
        @endforeach
    </div>
    <section class="mt-6 rounded-md border border-zinc-200 bg-white p-5">
        <h2 class="mb-4 font-semibold">หน่วยมิเตอร์และยอดเงิน</h2>
        <table class="min-w-full text-sm">
            <thead class="text-left text-xs font-semibold uppercase text-zinc-500"><tr><th class="py-2">ประเภท</th><th class="py-2 text-right">หน่วย</th><th class="py-2 text-right">ยอดเงิน</th></tr></thead>
            <tbody>
                @foreach ($utility as $row)
                    <tr class="border-t border-zinc-100"><td class="py-2">{{ \App\Support\ThaiLabel::enum($row->meter_type) }}</td><td class="py-2 text-right">{{ number_format($row->usage, 2) }}</td><td class="py-2 text-right">{{ number_format($row->amount, 2) }}</td></tr>
                @endforeach
            </tbody>
        </table>
    </section>
@endsection
