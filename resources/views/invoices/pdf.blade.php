<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="utf-8">
    <style>
        @font-face { font-family: 'TH Sarabun New'; src: url('{{ resource_path('fonts/THSarabunNew.ttf') }}') format('truetype'); font-weight: 400; }
        @font-face { font-family: 'TH Sarabun New'; src: url('{{ resource_path('fonts/THSarabunNew-Bold.ttf') }}') format('truetype'); font-weight: 700; }
        body { font-family: 'TH Sarabun New', sans-serif; color: #18181b; font-size: 16px; }
        table { width: 100%; border-collapse: collapse; }
        th, td { border-bottom: 1px solid #e4e4e7; padding: 7px; text-align: left; }
        .right { text-align: right; }
        .total { font-size: 18px; font-weight: 700; }
    </style>
</head>
<body>
    @include('invoices._document')
</body>
</html>
