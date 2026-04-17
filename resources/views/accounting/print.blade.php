<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>فاتورة محاسبية رقم {{ $accounting->id }}</title>
    <style>
        body {
            font-family: DejaVu Sans, sans-serif;
            font-size: 14px;
            color: #111827;
            direction: rtl;
            text-align: right;
            unicode-bidi: normal;
        }
        .container {
            width: 100%;
            max-width: 760px;
            margin: 0 auto;
        }
        .header {
            display: table;
            width: 100%;
            margin-bottom: 16px;
            direction: rtl;
        }
        .header > div {
            display: table-cell;
            vertical-align: top;
        }
        .header .right-meta {
            text-align: right;
        }
        .logo-wrap {
            text-align: center;
            margin-bottom: 12px;
        }
        .logo-wrap img {
            max-height: 72px;
            max-width: 200px;
        }
        .title {
            font-size: 22px;
            font-weight: bold;
            margin-bottom: 16px;
            text-align: right;
        }
        .meta {
            margin-bottom: 20px;
            text-align: right;
        }
        .meta div {
            margin-bottom: 6px;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 14px;
            direction: rtl;
        }
        th, td {
            border: 1px solid #2071e9;
            padding: 8px;
            text-align: right;
            direction: rtl;
        }
        th {
            background: #e5e7eb;
        }
        .notes {
            margin-top: 18px;
            padding: 10px;
            border: 1px solid #e5e7eb;
            background: #f9fafb;
            text-align: right;
        }
    </style>
</head>
<body dir="rtl">
    <div class="container">
        @if(!empty($logoDataUri))
            <div class="logo-wrap">
                <img src="{{ $logoDataUri }}" alt="شعار الشركة">
            </div>
        @endif
        <div class="header">
            <div class="right-meta">
                <div><strong>رقم الفاتورة:</strong> INV-ACC-{{ str_pad((string) $accounting->id, 5, '0', STR_PAD_LEFT) }}</div>
                <div><strong>التاريخ:</strong> {{ now()->format('Y-m-d') }}</div>
            </div>
            <div>
                <div class="title">فاتورة محاسبية</div>
                <div><strong>اسم الشركة:</strong> {{ $company }}</div>
            </div>
        </div>

        <div class="meta">
            <div><strong>رقم اللوحة / المرجع:</strong> {{ $accounting->plate_number ?: '-' }}</div>
            @if($trip)
                <div><strong>نوع البضاعة:</strong> {{ $trip->cargo_type }}</div>
                <div><strong>موقع التحميل:</strong> {{ $trip->loading_location }}</div>
                <div><strong>موقع التفريغ:</strong> {{ $trip->unloading_location }}</div>
                <div><strong>تاريخ الانطلاق:</strong> {{ $trip->start_date?->format('Y-m-d') }}</div>
            @endif
            <div><strong>الفترة:</strong> من {{ $accounting->date_from }} إلى {{ $accounting->date_to }}</div>
            <div><strong>العملة:</strong> {{ $currency?->name ?? '-' }} {{ $currency?->symbol ?? '' }}</div>
        </div>

        <table dir="rtl">
            <thead>
                <tr>
                    <th>سعر النقل</th>
                    <th>المصاريف</th>
                    <th>الإجمالي</th>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td>{{ number_format((float) $accounting->total_transport, 2) }}</td>
                    <td>{{ number_format((float) $accounting->total_expenses, 2) }}</td>
                    <td>{{ number_format((float) $accounting->total_profit, 2) }}</td>
                </tr>
            </tbody>
        </table>

        <div class="notes">
            <strong>ملاحظات:</strong> {{ $accounting->notes ?: '-' }}
        </div>
    </div>
</body>
</html>
