<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="utf-8">
    <title>{{ $invoice->invoice_number }}</title>
    <style>
        @font-face { font-family: 'TH Sarabun New'; src: url('{{ resource_path('fonts/THSarabunNew.ttf') }}') format('truetype'); font-weight: 400; }
        @font-face { font-family: 'TH Sarabun New'; src: url('{{ resource_path('fonts/THSarabunNew-Bold.ttf') }}') format('truetype'); font-weight: 700; }
        body { font-family: 'TH Sarabun New', Tahoma, sans-serif; color: #18181b; font-size: 16px; }
        table { width: 100%; border-collapse: collapse; }
        th, td { border-bottom: 1px solid #e4e4e7; padding: 8px; text-align: left; }
        .right { text-align: right; }
        .total { font-size: 18px; font-weight: 700; }
        @media print { .no-print { display: none; } body { margin: 0; } }
    </style>
</head>
<body>
    <button class="no-print" onclick="window.print()">พิมพ์</button>
    @include('invoices._document')
</body>
</html>
