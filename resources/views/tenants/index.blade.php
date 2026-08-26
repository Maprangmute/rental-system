@extends('layouts.app')

@section('title', 'ผู้เช่า')

@section('actions')
    <a href="{{ route('tenants.create') }}" class="rounded-md bg-zinc-950 px-3 py-2 text-sm font-semibold text-white hover:bg-zinc-800">เพิ่มผู้เช่า</a>
@endsection

@section('content')
    <div class="overflow-hidden rounded-md border border-zinc-200 bg-white">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-zinc-200 text-sm">
                <thead class="bg-zinc-50 text-left text-xs font-semibold uppercase tracking-wide text-zinc-500">
                    <tr>
                        <th class="px-4 py-3">ชื่อ</th>
                        <th class="px-4 py-3">เบอร์โทร</th>
                        <th class="px-4 py-3">อีเมล</th>
                        <th class="px-4 py-3">สัญญา</th>
                        <th class="px-4 py-3"></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-zinc-100">
                    @forelse ($tenants as $tenant)
                        <tr>
                            <td class="px-4 py-3 font-semibold">{{ $tenant->full_name }}</td>
                            <td class="px-4 py-3 text-zinc-600">{{ $tenant->phone }}</td>
                            <td class="px-4 py-3 text-zinc-600">{{ $tenant->email ?? '-' }}</td>
                            <td class="px-4 py-3 text-zinc-600">{{ $tenant->contracts_count }}</td>
                            <td class="px-4 py-3 text-right"><a class="font-semibold hover:underline" href="{{ route('tenants.show', $tenant) }}">เปิดดู</a></td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="px-4 py-8 text-center text-zinc-500">ยังไม่มีผู้เช่า</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
    <div class="mt-4">{{ $tenants->links() }}</div>
@endsection
