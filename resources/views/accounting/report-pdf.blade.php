@php
    $ar = static fn (string $s) => \App\Support\ArabicPdfText::shape($s);

    $moneyHtml = static function (float $amount): string {
        $num = number_format($amount, 2);

        // &#36; يظهر موثوقاً في DomPDF مع bidi أكثر من حرف $ النصي
        return '<span class="money" dir="ltr" style="unicode-bidi:isolate;">'
            .'<span class="usd-sym">&#36;</span>&#160;'
            .htmlspecialchars($num, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8')
            .'</span>';
    };
@endphp
<!DOCTYPE html>
{{-- صفحة LTR بالكامل: DomPDF يثبّت ترتيب الأعمدة يسار→يمين؛ النص العربي في جزر dir=rtl --}}
<html lang="ar" dir="ltr">
<head>
    <meta charset="UTF-8">
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>
    <title>{{ $title }}</title>
    <style>
        @page { margin: 12mm 10mm; }
        * { box-sizing: border-box; }
        html {
            direction: ltr;
            text-align: left;
        }
        body {
            font-family: DejaVu Sans, sans-serif;
            font-size: 12px;
            color: #0f172a;
            direction: ltr;
            text-align: left;
            line-height: 1.55;
            margin: 0;
            padding: 0;
            background-color: #e0f2fe;
        }
        .block-rtl {
            direction: rtl;
            text-align: right;
        }
        table {
            direction: ltr;
            border-collapse: collapse;
        }
        table.layout-ltr {
            direction: ltr;
        }
        table.layout-ltr th,
        table.layout-ltr td {
            direction: ltr;
        }

        .shell {
            width: 100%;
            background-color: #e0f2fe;
        }
        .shell-pad {
            padding: 16px 14px;
        }
        .card-wrap {
            width: 100%;
            max-width: 100%;
            margin: 0 auto;
        }
        .card {
            width: 100%;
            background-color: #ffffff;
            border: 1px solid #bae6fd;
            border-radius: 10px;
            box-shadow: 0 8px 20px -6px rgba(14, 116, 179, 0.15);
        }
        .card-body {
            padding: 18px;
        }

        .header-block {
            margin-bottom: 16px;
            padding-bottom: 14px;
            border-bottom: 2px solid #38bdf8;
        }
        .company {
            font-size: 18px;
            font-weight: bold;
            color: #0f172a;
            margin: 0 0 6px 0;
        }
        .title {
            font-size: 20px;
            font-weight: bold;
            color: #0369a1;
            margin: 6px 0;
        }
        .muted {
            color: #475569;
            font-size: 11px;
            margin-top: 6px;
            text-align: right;
        }

        .meta-table {
            width: 100%;
            margin-bottom: 16px;
            border: 1px solid #bae6fd;
            border-radius: 8px;
            overflow: hidden;
        }
        .meta-table td {
            padding: 10px 12px;
            border: 1px solid #e0f2fe;
            font-size: 12px;
            text-align: right;
            color: #0f172a;
            direction: rtl;
        }
        .meta-table strong {
            color: #0369a1;
        }

        /* الجدول الرئيسي: أول عمود يساراً = تاريخ الانطلاق (صفحة LTR) */
        table.data {
            width: 100%;
            border: 1px solid #bae6fd;
            border-radius: 8px;
            overflow: hidden;
            margin-top: 4px;
            font-size: 10px;
            direction: ltr !important;
        }
        table.data th,
        table.data td {
            border: 1px solid #e0f2fe;
            padding: 7px 5px;
            vertical-align: top;
            color: #0f172a;
            direction: ltr;
        }
        table.data thead th {
            background-color: #bae6fd;
            font-weight: bold;
            font-size: 10px;
            color: #0f172a;
            text-align: center;
        }
        table.data tbody td {
            background-color: #ffffff;
        }
        table.data td.text-cell {
            text-align: right;
            direction: rtl;
        }
        table.data td.num-cell {
            text-align: center;
            white-space: nowrap;
            direction: ltr !important;
        }

        .money {
            display: inline-block;
            direction: ltr !important;
            unicode-bidi: isolate;
            font-family: DejaVu Sans, sans-serif;
            font-size: 10px;
            font-weight: bold;
            font-variant-numeric: tabular-nums;
        }
        .money .usd-sym {
            font-weight: bold;
            font-family: DejaVu Sans, sans-serif;
        }

        .totals {
            margin-top: 16px;
            width: 100%;
            border-collapse: collapse;
            border: 1px solid #bae6fd;
            border-radius: 8px;
            overflow: hidden;
        }
        .totals td {
            border: 1px solid #e0f2fe;
            padding: 11px 12px;
            font-weight: bold;
            font-size: 12px;
            color: #0f172a;
        }
        .totals .label {
            background-color: #7dd3fc;
            width: 58%;
            color: #0c4a6e;
            text-align: right;
            direction: rtl;
        }
        .totals .amt {
            text-align: right;
            direction: ltr !important;
            width: 42%;
        }

        .signatures {
            margin-top: 28px;
            width: 100%;
            border-collapse: collapse;
        }
        .signatures td {
            width: 50%;
            padding: 24px 10px 6px;
            border-top: 2px solid #bae6fd;
            text-align: center;
            font-size: 11px;
            font-weight: bold;
            color: #475569;
            direction: rtl;
        }
    </style>
</head>
<body dir="ltr">
    <table class="shell" dir="ltr">
        <tr>
            <td class="shell-pad" align="center">
                <table class="card-wrap" dir="ltr">
                    <tr>
                        <td>
                            <table class="card" dir="ltr">
                                <tr>
                                    <td class="card-body" style="border: none;">
                                        <div class="header-block block-rtl">
                                            <div class="company">{{ $company }}</div>
                                            <div class="title">{{ $title }}</div>
                                            <div class="muted">{{ $generatedAt }}</div>
                                        </div>

                                        <table class="meta-table layout-ltr" dir="ltr">
                                            <tr>
                                                <td><strong>{{ $ar('رقم اللوحة') }}:</strong> {{ $plate_number }}</td>
                                                <td><strong>{{ $ar('اسم السائق') }}:</strong> {{ $driver_name }}</td>
                                            </tr>
                                            <tr>
                                                <td colspan="2" style="direction: rtl; text-align: right;"><strong>{{ $ar('من تاريخ') }}:</strong> {{ $date_from }} &nbsp;&nbsp; <strong>{{ $ar('إلى تاريخ') }}:</strong> {{ $date_to }}</td>
                                            </tr>
                                        </table>

                                        <table class="data layout-ltr" dir="ltr">
                                            <thead>
                                                <tr>
                                                    <th>{{ $ar('تاريخ الانطلاق') }}</th>
                                                    <th>{{ $ar('نوع البضاعة') }}</th>
                                                    <th>{{ $ar('موقع التحميل') }}</th>
                                                    <th>{{ $ar('موقع التفريغ') }}</th>
                                                    <th>{{ $ar('أجرة الرحلة') }}</th>
                                                    <th>{{ $ar('صيانة') }}</th>
                                                    <th>{{ $ar('وقود') }}</th>
                                                    <th>{{ $ar('أخرى') }}</th>
                                                    <th>{{ $ar('إجمالي المصاريف') }}</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                @forelse($rows as $row)
                                                    <tr>
                                                        <td class="text-cell">{{ $row->start_date }}</td>
                                                        <td class="text-cell">{{ $row->cargo_type }}</td>
                                                        <td class="text-cell">{{ $row->loading_location }}</td>
                                                        <td class="text-cell">{{ $row->unloading_location }}</td>
                                                        <td class="num-cell">{!! $moneyHtml((float) $row->trip_price) !!}</td>
                                                        <td class="num-cell">{!! $moneyHtml((float) $row->expense_maintenance) !!}</td>
                                                        <td class="num-cell">{!! $moneyHtml((float) $row->expense_fuel) !!}</td>
                                                        <td class="num-cell">{!! $moneyHtml((float) $row->expense_other) !!}</td>
                                                        <td class="num-cell">{!! $moneyHtml((float) $row->row_expenses_sum) !!}</td>
                                                    </tr>
                                                @empty
                                                    <tr><td colspan="9" style="text-align:center; direction: rtl;">{{ $ar('لا توجد بيانات') }}</td></tr>
                                                @endforelse
                                            </tbody>
                                        </table>

                                        <table class="totals layout-ltr" dir="ltr">
                                            <tr>
                                                <td class="label">{{ $ar('إجمالي أجور النقل') }}</td>
                                                <td class="amt">{!! $moneyHtml((float) $totals['total_transport']) !!}</td>
                                            </tr>
                                            <tr>
                                                <td class="label">{{ $ar('إجمالي المصاريف') }}</td>
                                                <td class="amt">{!! $moneyHtml((float) $totals['total_expenses']) !!}</td>
                                            </tr>
                                            <tr>
                                                <td class="label">{{ $ar('الصافي') }}</td>
                                                <td class="amt">{!! $moneyHtml((float) $totals['net_total']) !!}</td>
                                            </tr>
                                        </table>

                                        <table class="signatures layout-ltr" dir="ltr">
                                            <tr>
                                                <td style="direction: rtl;">{{ $ar('توقيع المحاسب') }}</td>
                                                <td style="direction: rtl;">{{ $ar('توقيع المدير') }}</td>
                                            </tr>
                                        </table>
                                    </td>
                                </tr>
                            </table>
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
