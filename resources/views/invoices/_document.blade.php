<h1>ใบแจ้งหนี้</h1>
<p><strong>{{ $invoice->room->property->name }}</strong></p>
<p>เลขที่ใบแจ้งหนี้: {{ $invoice->invoice_number }} | ห้อง: {{ $invoice->room->room_number }} | ผู้เช่า: {{ $invoice->tenant->full_name }}</p>
<p>รอบบิล: {{ \App\Support\ThaiDate::date($invoice->period_start) }} - {{ \App\Support\ThaiDate::date($invoice->period_end) }} | วันที่ออก: {{ \App\Support\ThaiDate::date($invoice->issue_date) }} | ครบกำหนด: {{ \App\Support\ThaiDate::date($invoice->due_date) }}</p>
<table>
    <thead><tr><th>รายการ</th><th class="right">จำนวน</th><th class="right">ราคาต่อหน่วย</th><th class="right">ยอดเงิน</th></tr></thead>
    <tbody>
        @foreach ($invoice->items as $item)
            <tr><td>{{ $item->description }}</td><td class="right">{{ number_format($item->quantity, 2) }} {{ $item->unit }}</td><td class="right">{{ number_format($item->unit_price, 2) }}</td><td class="right">{{ number_format($item->amount, 2) }}</td></tr>
        @endforeach
    </tbody>
</table>
<table style="margin-top: 20px;">
    <tr><td>ยอดก่อนส่วนลด</td><td class="right">{{ number_format($invoice->subtotal, 2) }}</td></tr>
    <tr><td>ส่วนลด</td><td class="right">{{ number_format($invoice->discount, 2) }}</td></tr>
    <tr><td class="total">ยอดรวม</td><td class="right total">{{ number_format($invoice->total, 2) }}</td></tr>
    <tr><td>ค้างชำระ</td><td class="right">{{ number_format($invoice->outstanding_amount, 2) }}</td></tr>
</table>
<p style="margin-top: 28px;">สามารถชำระเงินผ่านหน้าชำระเงินของผู้เช่า ระบบ PromptPay QR จะเพิ่มในเฟสถัดไป</p>
