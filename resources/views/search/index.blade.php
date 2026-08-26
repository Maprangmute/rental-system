@extends('layouts.app')

@section('title', 'ค้นหา')

@section('content')
    <form method="GET" action="{{ route('search') }}" class="mb-5 rounded-md border border-zinc-200 bg-white p-4">
        <input name="q" value="{{ $q }}" placeholder="เลขห้อง ผู้เช่า เบอร์โทร เลขสัญญา ใบแจ้งหนี้ ใบเสร็จ">
    </form>

    @foreach ([
        'ห้อง' => [$rooms, fn ($room) => route('rooms.show', $room), fn ($room) => $room->room_number],
        'ผู้เช่า' => [$tenants, fn ($tenant) => route('tenants.show', $tenant), fn ($tenant) => $tenant->full_name.' · '.$tenant->phone],
        'สัญญา' => [$contracts, fn ($contract) => route('contracts.show', $contract), fn ($contract) => $contract->contract_number.' · ห้อง '.$contract->room->room_number],
        'ใบแจ้งหนี้' => [$invoices, fn ($invoice) => route('invoices.show', $invoice), fn ($invoice) => $invoice->invoice_number.' · ห้อง '.$invoice->room->room_number],
        'ใบเสร็จ' => [$receipts, fn ($receipt) => route('receipts.show', $receipt), fn ($receipt) => $receipt->receipt_number],
    ] as $label => [$items, $url, $text])
        <section class="mb-4 rounded-md border border-zinc-200 bg-white p-5">
            <h2 class="mb-3 font-semibold">{{ $label }}</h2>
            <div class="divide-y divide-zinc-100">
                @forelse ($items as $item)
                    <a href="{{ $url($item) }}" class="block py-2 text-sm font-medium hover:underline">{{ $text($item) }}</a>
                @empty
                    <div class="py-2 text-sm text-zinc-500">ไม่พบข้อมูล</div>
                @endforelse
            </div>
        </section>
    @endforeach
@endsection
