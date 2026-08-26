@extends('layouts.app')

@section('title', 'แดชบอร์ด')
@section('subtitle', 'งานที่ต้องทำก่อน ตัวเลขสรุปทีหลัง')

@section('actions')
    <a href="{{ route('move-ins.create') }}" class="rounded-md bg-zinc-950 px-3 py-2 text-sm font-semibold text-white hover:bg-zinc-800">ย้ายเข้า</a>
@endsection

@section('content')
    <section class="mb-6">
        <h2 class="mb-3 text-sm font-semibold uppercase tracking-wide text-zinc-500">งานวันนี้</h2>
        <div class="grid gap-3 md:grid-cols-3">
            <a href="{{ route('move-ins.create') }}" class="rounded-md border border-zinc-200 bg-white p-4 hover:border-zinc-300">
                <div class="text-2xl font-semibold">{{ $roomsWaitingMoveIn }}</div>
                <div class="text-sm text-zinc-500">ห้องว่างพร้อมย้ายเข้า</div>
            </a>
            <a href="{{ route('rooms.index') }}" class="rounded-md border border-zinc-200 bg-white p-4 hover:border-zinc-300">
                <div class="text-2xl font-semibold">{{ $activeContracts }}</div>
                <div class="text-sm text-zinc-500">สัญญาที่ใช้งานอยู่</div>
            </a>
            <a href="{{ route('tenants.index') }}" class="rounded-md border border-zinc-200 bg-white p-4 hover:border-zinc-300">
                <div class="text-2xl font-semibold">{{ $tenantCount }}</div>
                <div class="text-sm text-zinc-500">ผู้เช่าในระบบ</div>
            </a>
            <a href="{{ route('meters.batch') }}" class="rounded-md border border-zinc-200 bg-white p-4 hover:border-zinc-300">
                <div class="text-2xl font-semibold">{{ $waitingMeter }}</div>
                <div class="text-sm text-zinc-500">ห้องที่ต้องจดมิเตอร์</div>
            </a>
            <a href="{{ route('billing-cycles.index') }}" class="rounded-md border border-zinc-200 bg-white p-4 hover:border-zinc-300">
                <div class="text-2xl font-semibold">{{ $billingNeedsReview }}</div>
                <div class="text-sm text-zinc-500">บิลรอตรวจสอบ</div>
            </a>
            <a href="{{ route('billing-cycles.index') }}" class="rounded-md border border-zinc-200 bg-white p-4 hover:border-zinc-300">
                <div class="text-2xl font-semibold">{{ $billingReady }}</div>
                <div class="text-sm text-zinc-500">บิลพร้อมยืนยัน</div>
            </a>
            <a href="{{ route('billing-cycles.index') }}" class="rounded-md border border-zinc-200 bg-white p-4 hover:border-zinc-300">
                <div class="text-2xl font-semibold">{{ $invoicesIssued }}</div>
                <div class="text-sm text-zinc-500">ใบแจ้งหนี้ที่ออกแล้ว</div>
            </a>
        </div>
    </section>

    <section>
        <h2 class="mb-3 text-sm font-semibold uppercase tracking-wide text-zinc-500">สรุปห้องพัก</h2>
        <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
            @foreach ([
                ['ห้องทั้งหมด', $totalRooms],
                ['มีผู้เช่า', $occupiedRooms],
                ['ว่าง', $vacantRooms],
                ['ซ่อมบำรุง', $maintenanceRooms],
            ] as [$label, $value])
                <div class="rounded-md border border-zinc-200 bg-white p-4">
                    <div class="text-sm text-zinc-500">{{ $label }}</div>
                    <div class="mt-2 text-2xl font-semibold">{{ $value }}</div>
                </div>
            @endforeach
        </div>
    </section>
@endsection
