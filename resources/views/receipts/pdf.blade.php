<!DOCTYPE html>
<html lang="th">
<head><meta charset="utf-8"><style>
@font-face { font-family: 'TH Sarabun New'; src: url('{{ resource_path('fonts/THSarabunNew.ttf') }}') format('truetype'); font-weight: 400; }
@font-face { font-family: 'TH Sarabun New'; src: url('{{ resource_path('fonts/THSarabunNew-Bold.ttf') }}') format('truetype'); font-weight: 700; }
body { font-family: 'TH Sarabun New', sans-serif; font-size: 18px; color: #18181b; }
table { width: 100%; border-collapse: collapse; } td { padding: 7px; border-bottom: 1px solid #ddd; }
.right { text-align: right; } .total { font-size: 22px; font-weight: 700; }
</style></head>
<body>
<h1>ใบเสร็จรับเงิน</h1>
<p>เลขที่ {{ $receipt->receipt_number }} วันที่ {{ \App\Support\ThaiDate::date($receipt->issue_date) }}</p>
<p>ผู้เช่า {{ $receipt->tenant->full_name }}</p>
<table>
    <tr><td>วิธีชำระ</td><td class="right">{{ $receipt->payment_method->value }}</td></tr>
    <tr><td>เลขอ้างอิง</td><td class="right">{{ $receipt->transaction_reference ?? '-' }}</td></tr>
    <tr><td class="total">ยอดรับเงิน</td><td class="right total">{{ number_format($receipt->amount, 2) }}</td></tr>
</table>
</body></html>
