<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $invoice->invoice_number }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-zinc-50 text-zinc-950">
    <main class="mx-auto max-w-3xl px-4 py-6">
        <section class="rounded-md border border-zinc-200 bg-white p-5">
            <h1 class="text-xl font-semibold">ใบแจ้งค่าใช้จ่าย</h1>
            <p class="mt-1 text-sm text-zinc-500">{{ $invoice->room->property->name }} · ห้อง {{ $invoice->room->room_number }}</p>
            <div class="mt-5 grid gap-3 text-sm sm:grid-cols-2">
                <div>เลขที่: <strong>{{ $invoice->invoice_number }}</strong></div>
                <div>ผู้เช่า: <strong>{{ $invoice->tenant->full_name }}</strong></div>
                <div>รอบบิล: {{ \App\Support\ThaiDate::date($invoice->period_start) }} - {{ \App\Support\ThaiDate::date($invoice->period_end) }}</div>
                <div>ครบกำหนด: <strong>{{ \App\Support\ThaiDate::date($invoice->due_date) }}</strong></div>
            </div>
            <table class="mt-5 min-w-full divide-y divide-zinc-200 text-sm">
                <tbody class="divide-y divide-zinc-100">
                    @foreach($invoice->items as $item)
                        <tr><td class="py-2">{{ $item->description }}</td><td class="py-2 text-right">{{ number_format($item->amount, 2) }}</td></tr>
                    @endforeach
                </tbody>
            </table>
            <dl class="mt-5 space-y-2 text-sm">
                <div class="flex justify-between"><dt>ยอดรวม</dt><dd>{{ number_format($invoice->total, 2) }}</dd></div>
                <div class="flex justify-between"><dt>ชำระแล้ว</dt><dd>{{ number_format($invoice->paid_amount, 2) }}</dd></div>
                <div class="flex justify-between border-t pt-2 text-lg font-semibold"><dt>ยอดคงเหลือ</dt><dd>{{ number_format($invoice->outstanding_amount, 2) }}</dd></div>
            </dl>
            <div class="mt-5 rounded-md border border-zinc-200 bg-zinc-50 p-4 text-center text-sm">
                @if($promptPayQrDataUri)
                    <div class="font-semibold">สแกน QR เพื่อโอนเงิน</div>
                    <div class="mt-1 text-zinc-500">PromptPay {{ $promptPayIdentifier }} · ยอด {{ number_format($invoice->outstanding_amount, 2) }} บาท</div>
                    <img src="{{ $promptPayQrDataUri }}" alt="QR โอนเงินสำหรับชำระค่าเช่า" class="mx-auto mt-4 h-64 w-64 rounded-md border border-zinc-200 bg-white p-3">
                    <details class="mt-3 text-left">
                        <summary class="cursor-pointer text-xs font-medium text-zinc-500">ข้อมูล QR</summary>
                        <div class="mt-2 break-all font-mono text-[11px] text-zinc-600">{{ $promptPayPayload }}</div>
                    </details>
                @else
                    ยังไม่ได้ตั้งค่า PromptPay
                @endif
            </div>
        </section>

        <section class="mt-4 rounded-md border border-zinc-200 bg-white p-5">
            <h2 class="font-semibold">อัปโหลดสลิป</h2>
            <form method="POST" action="{{ route('public.bill.slip', $token->token) }}" enctype="multipart/form-data" class="mt-4 grid gap-3 sm:grid-cols-3">
                @csrf
                <input type="number" step="0.01" min="0.01" name="submitted_amount" placeholder="ยอดที่โอน" class="rounded-md border-zinc-300 text-sm">
                <input type="file" name="slip" class="text-sm sm:col-span-1" required>
                <button class="rounded-md bg-zinc-950 px-3 py-2 text-sm font-semibold text-white">ส่งสลิป</button>
            </form>
            @if(session('status'))<p class="mt-3 text-sm text-emerald-700">{{ session('status') }}</p>@endif
        </section>
    </main>
</body>
</html>
