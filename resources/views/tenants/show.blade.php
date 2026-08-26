@extends('layouts.app')

@section('title', $tenant->full_name)
@section('subtitle', $tenant->phone)

@section('actions')
    <a href="{{ route('tenants.edit', $tenant) }}" class="rounded-md border border-zinc-300 px-3 py-2 text-sm font-semibold text-zinc-700">แก้ไข</a>
@endsection

@section('content')
    <div class="grid gap-4 lg:grid-cols-3">
        <section class="rounded-md border border-zinc-200 bg-white p-5 lg:col-span-1">
            <h2 class="mb-4 font-semibold">ผู้เช่า</h2>
            <dl class="space-y-3 text-sm">
                <div><dt class="text-zinc-500">เบอร์โทร</dt><dd class="font-medium">{{ $tenant->phone }}</dd></div>
                <div><dt class="text-zinc-500">อีเมล</dt><dd class="font-medium">{{ $tenant->email ?? '-' }}</dd></div>
                <div><dt class="text-zinc-500">บัตรประชาชน / พาสปอร์ต</dt><dd class="font-medium">{{ $tenant->citizen_id ?? $tenant->passport ?? '-' }}</dd></div>
                <div><dt class="text-zinc-500">LINE User ID</dt><dd class="font-medium">{{ $tenant->line_user_id ?? 'ยังไม่ได้ผูก' }}</dd></div>
            </dl>
            <form method="POST" action="{{ route('tenants.line-link-token.store', $tenant) }}" class="mt-4">
                @csrf
                <button class="w-full rounded-md border border-zinc-300 px-3 py-2 text-sm font-semibold">สร้างรหัสผูก LINE</button>
            </form>
        </section>
        <section class="rounded-md border border-zinc-200 bg-white p-5 lg:col-span-2">
            <h2 class="mb-4 font-semibold">สัญญา</h2>
            <div class="space-y-3">
                @forelse ($tenant->contracts as $contract)
                    <a href="{{ route('rooms.show', $contract->room) }}" class="flex items-center justify-between rounded-md bg-zinc-50 px-3 py-2 text-sm hover:bg-zinc-100">
                        <span class="font-medium">{{ $contract->contract_number }} · ห้อง {{ $contract->room->room_number }}</span>
                        <span class="rounded-full bg-white px-2 py-1 text-xs font-semibold">{{ \App\Support\ThaiLabel::enum($contract->status) }}</span>
                    </a>
                @empty
                    <p class="text-sm text-zinc-500">ยังไม่มีสัญญา</p>
                @endforelse
            </div>
        </section>
    </div>
@endsection
