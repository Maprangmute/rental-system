@extends('layouts.app')

@section('title', 'ตรวจสลิป')
@section('subtitle', 'การอัปโหลดสลิปยังไม่ถือว่าชำระเงิน จนกว่าเจ้าของจะยืนยัน')

@section('content')
    <div class="grid gap-4">
        @forelse ($submissions as $submission)
            <section class="rounded-md border border-zinc-200 bg-white p-5">
                <div class="grid gap-4 lg:grid-cols-4">
                    <div class="lg:col-span-3">
                        <div class="font-semibold">{{ $submission->invoice->invoice_number }} · ห้อง {{ $submission->invoice->room->room_number }}</div>
                        <div class="mt-1 text-sm text-zinc-500">{{ $submission->invoice->tenant->full_name }} · ค้าง {{ number_format($submission->invoice->outstanding_amount, 2) }} · ส่งมา {{ $submission->submitted_amount ? number_format($submission->submitted_amount, 2) : '-' }}</div>
                        <div class="mt-2 text-sm">สถานะ: <span class="font-semibold">{{ \App\Support\ThaiLabel::enum($submission->verification_status) }}</span> {{ $submission->verification_message }}</div>
                        <dl class="mt-3 grid gap-2 rounded-md bg-zinc-50 p-3 text-xs text-zinc-600 sm:grid-cols-2">
                            <div><dt class="font-medium text-zinc-500">ตัวตรวจสอบ</dt><dd>{{ $submission->verification_provider ?: 'MANUAL' }}</dd></div>
                            <div><dt class="font-medium text-zinc-500">เลขอ้างอิง</dt><dd>{{ $submission->transaction_reference ?: '-' }}</dd></div>
                            <div><dt class="font-medium text-zinc-500">ยอดที่อ่านจาก QR</dt><dd>{{ $submission->detected_amount ? number_format($submission->detected_amount, 2) : '-' }}</dd></div>
                            <div><dt class="font-medium text-zinc-500">วันที่ส่งสลิป</dt><dd>{{ $submission->submitted_at ? \App\Support\ThaiDate::dateTime($submission->submitted_at) : '-' }}</dd></div>
                            @if($submission->qr_payload)
                                <div class="sm:col-span-2"><dt class="font-medium text-zinc-500">QR Payload</dt><dd class="mt-1 break-all font-mono text-[11px] text-zinc-700">{{ $submission->qr_payload }}</dd></div>
                            @endif
                        </dl>
                    </div>
                    <form method="POST" action="{{ route('payments.verify.update', $submission) }}" class="space-y-2">
                        @csrf
                        <input type="number" step="0.01" min="0.01" name="amount" value="{{ $submission->submitted_amount ?? $submission->invoice->outstanding_amount }}" class="w-full rounded-md border-zinc-300 text-sm">
                        <button name="action" value="confirm" class="w-full rounded-md bg-zinc-950 px-3 py-2 text-sm font-semibold text-white">ยืนยันการชำระเงิน</button>
                        <button name="action" value="mismatch" class="w-full rounded-md border border-amber-300 px-3 py-2 text-sm font-semibold text-amber-700">ยอดไม่ตรง</button>
                        <button name="action" value="reject" class="w-full rounded-md border border-red-300 px-3 py-2 text-sm font-semibold text-red-700">ปฏิเสธ</button>
                    </form>
                </div>
            </section>
        @empty
            <div class="rounded-md border border-zinc-200 bg-white p-8 text-center text-zinc-500">ไม่มีสลิปรอตรวจ</div>
        @endforelse
    </div>
    <div class="mt-4">{{ $submissions->links() }}</div>
@endsection
