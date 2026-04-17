@php
    $ar = static fn (string $s) => \App\Support\ArabicPdfText::shape($s);

    /**
     * مبلغ بصيغة HTML: رمز الدولار صريح (&#36;) داخل عزل LTR حتى لا يختفي مع RTL في DomPDF.
     *
     * @return string HTML آمن للعرض بـ {!! !!}
     */
    $moneyHtml = static function (float $amount): string {
        $num = number_format($amount, 2);
        // حرف $ حرفي + مسافة رقمية؛ بعض عارضات PDF تتعثر مع &#36; فقط
        $dollar = '$';

        return '<span class="money" dir="ltr"><span class="usd-sym">'.htmlspecialchars($dollar, ENT_QUOTES, 'UTF-8').'</span>&#160;'.htmlspecialchars($num, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8').'</span>';
    };

    $notesRaw = $invoice->notes ?? $invoice->trip?->notes ?? null;
    $notesText = ($notesRaw !== null && $notesRaw !== '') ? trim((string) $notesRaw) : '—';
    $notesText = $notesText !== '—' ? \App\Support\ArabicPdfText::shape($notesText) : $notesText;

    /** PDF-friendly: embed file as data URI when present; else absolute URL for DomPDF remote fetch */
    $logoRelative = 'images/logo.png';
    $logoFullPath = public_path($logoRelative);
    $headerLogoSrc = url($logoRelative);
    if (is_file($logoFullPath) && is_readable($logoFullPath)) {
        $ext = strtolower(pathinfo($logoFullPath, PATHINFO_EXTENSION));
        $mime = match ($ext) {
            'jpg', 'jpeg' => 'image/jpeg',
            'gif' => 'image/gif',
            'webp' => 'image/webp',
            'svg' => 'image/svg+xml',
            default => 'image/png',
        };
        $headerLogoSrc = 'data:'.$mime.';base64,'.base64_encode((string) file_get_contents($logoFullPath));
    }
@endphp
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>
    <title>فاتورة — {{ $invoiceNumber }}</title>
    <style>
        @page { margin: 11mm 9mm; }
        * { box-sizing: border-box; }
        html {
            direction: rtl;
            text-align: right;
        }
        body {
            /* Cairo لا يُضمَّن في PDF؛ DejaVu Sans أوضح للأرقام والعربية مع DomPDF */
            font-family: DejaVu Sans, sans-serif;
            font-size: 14px;
            color: #0f172a;
            direction: rtl;
            text-align: right;
            unicode-bidi: normal;
            line-height: 1.65;
            margin: 0;
            padding: 0;
            background-color: #e0f2fe;
            -webkit-font-smoothing: antialiased;
        }
        table {
            direction: rtl;
            border-collapse: collapse;
        }
        th, td {
            direction: rtl;
            text-align: right;
            vertical-align: middle;
        }

        .shell {
            width: 100%;
            background-color: #e0f2fe;
        }
        .shell-pad {
            padding: 24px 20px;
        }
        .card-wrap {
            width: 100%;
            max-width: 740px;
            margin: 0 auto;
        }
        .card {
            width: 100%;
            background-color: #ffffff;
            border: 1px solid #bae6fd;
            border-radius: 10px;
            box-shadow: 0 10px 25px -5px rgba(14, 116, 179, 0.18), 0 8px 10px -6px rgba(14, 116, 179, 0.12);
        }
        .card-body {
            padding: 20px;
        }

        /* RTL: الشعار يمين الصفحة ثم النصوص نحو اليسار */
        .header-block {
            width: 100%;
            border-bottom: 2px solid #38bdf8;
            padding-bottom: 18px;
            margin-bottom: 20px;
        }
        .header-row {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 0;
        }
        .header-logo-cell {
            vertical-align: middle;
            text-align: left;
            width: 1%;
            white-space: nowrap;
            padding: 0;
        }
        .header-text-cell {
            vertical-align: middle;
            text-align: right;
            padding: 0;
            padding-inline-end: 16px;
            width: auto;
        }
        .header-logo-img {
            height: 60px;
            width: auto;
            max-width: 220px;
            object-fit: contain;
            display: block;
            margin-left: 0;
            margin-right: auto;
        }
        .company-name {
            font-size: 21px;
            font-weight: bold;
            color: #0f172a;
            margin: 0 0 8px 0;
            letter-spacing: 0.02em;
        }
        .doc-title {
            font-size: 29px;
            font-weight: bold;
            color: #0369a1;
            margin: 0 0 10px 0;
            line-height: 1.25;
        }
        .meta-subtle {
            font-size: 12px;
            color: #475569;
            margin: 0;
        }

        .meta-grid {
            width: 100%;
            margin-bottom: 24px;
            border: 1px solid #bae6fd;
            border-radius: 10px;
            overflow: hidden;
            background-color: #ffffff;
        }
        .meta-grid td {
            padding: 14px 18px;
            border: 1px solid #e0f2fe;
            width: 50%;
            vertical-align: top;
            text-align: right;
            direction: rtl;
        }
        .meta-grid.layout-ltr td {
            direction: rtl;
        }
        .label {
            font-size: 12px;
            font-weight: bold;
            color: #334155;
            text-transform: none;
            margin-bottom: 6px;
            display: block;
        }
        .value {
            font-size: 16px;
            font-weight: bold;
            color: #0f172a;
        }

        .section-heading {
            font-size: 15px;
            font-weight: bold;
            color: #0369a1;
            margin: 0 0 12px 0;
            padding-bottom: 8px;
            border-bottom: 2px solid #bae6fd;
            text-align: right;
        }

        .erp-table {
            width: 100%;
            margin-bottom: 22px;
            border: 1px solid #bae6fd;
            border-radius: 10px;
            overflow: hidden;
        }
        /* جداول بيانات: LTR لترتيب أعمدة ثابت في DomPDF (اليمين/اليسار كما في المعاينة) */
        table.layout-ltr {
            direction: ltr;
        }
        table.layout-ltr th,
        table.layout-ltr td {
            direction: ltr;
        }

        .erp-table th,
        .erp-table td {
            border: 1px solid #e0f2fe;
            padding: 13px 16px;
            font-size: 14px;
            color: #0f172a;
        }
        .erp-table thead th {
            background-color: #bae6fd;
            color: #0f172a;
            font-weight: bold;
            font-size: 14px;
            text-align: center;
        }
        .erp-table tbody td {
            background-color: #ffffff;
        }
        .erp-table .col-label {
            width: 34%;
            background-color: #f0f9ff;
            font-weight: bold;
            color: #0f172a;
            text-align: right;
            direction: rtl;
        }
        .erp-table tbody td:not(.col-label) {
            text-align: right;
            direction: rtl;
        }

        .figures-table {
            width: 100%;
            margin-bottom: 20px;
            border: 1px solid #bae6fd;
            border-radius: 10px;
            overflow: hidden;
        }
        .figures-table th,
        .figures-table td {
            border: 1px solid #e0f2fe;
            padding: 13px 16px;
            font-size: 14px;
            color: #0f172a;
            vertical-align: middle;
            text-align: center;
        }
        .figures-table thead th {
            background-color: #bae6fd;
            font-weight: bold;
            color: #0f172a;
            font-size: 14px;
        }

        .money {
            display: inline-block;
            direction: ltr;
            unicode-bidi: embed;
            font-family: DejaVu Sans, sans-serif;
            font-size: 14px;
            font-weight: bold;
            font-variant-numeric: tabular-nums;
            letter-spacing: 0.03em;
            white-space: nowrap;
        }
        .money .usd-sym {
            font-weight: bold;
            font-family: DejaVu Sans, sans-serif;
        }

        .summary-box {
            width: 100%;
            background-color: #7dd3fc;
            border: 1px solid #38bdf8;
            border-radius: 10px;
            margin-bottom: 20px;
            box-shadow: inset 0 1px 0 rgba(255, 255, 255, 0.35);
        }
        .summary-box td {
            padding: 18px 20px;
            text-align: right;
        }
        .summary-inner {
            width: 100%;
        }
        .summary-inner td {
            padding: 10px 0;
            border: none;
            font-size: 15px;
            color: #0f172a;
        }
        .summary-inner .sum-label {
            font-weight: bold;
            color: #0c4a6e;
            text-align: right;
            vertical-align: middle;
            width: 56%;
            direction: rtl;
        }
        .summary-inner .sum-value {
            font-weight: bold;
            text-align: left !important;
            color: #0f172a;
            font-size: 15px;
            direction: ltr;
            vertical-align: middle;
            width: 44%;
        }
        .profit-row td {
            padding-top: 14px;
            border-top: 2px solid #0284c7 !important;
            background-color: rgba(255, 255, 255, 0.55);
        }
        .profit-row .sum-label {
            font-size: 15px;
            color: #075985;
        }
        .profit-row .sum-value {
            font-size: 17px;
            color: #0c4a6e;
            font-weight: bold;
        }
        .profit-row .sum-value .money {
            font-size: 18px;
        }

        .grand-total-wrap {
            width: 100%;
            margin-bottom: 20px;
            padding: 16px 18px;
            background-color: #f0f9ff;
            border: 1px solid #bae6fd;
            border-radius: 10px;
        }
        .grand-total-wrap td {
            padding: 0;
            border: none;
            vertical-align: middle;
        }
        .grand-label {
            font-size: 14px;
            font-weight: bold;
            color: #0f172a;
            text-align: right;
            width: 56%;
            direction: rtl;
        }
        .grand-value {
            font-size: 19px;
            font-weight: bold;
            color: #0369a1;
            text-align: left !important;
            direction: ltr;
        }

        .notes-box {
            width: 100%;
            margin-bottom: 22px;
            padding: 16px 18px;
            border: 1px dashed #7dd3fc;
            border-radius: 10px;
            background-color: #f8fafc;
            text-align: right;
        }
        .notes-title {
            font-size: 12px;
            font-weight: bold;
            color: #475569;
            margin: 0 0 10px 0;
        }
        .notes-body {
            font-size: 13px;
            color: #0f172a;
            margin: 0;
            white-space: pre-wrap;
            word-break: break-word;
            line-height: 1.6;
        }

        .currency-hint {
            font-size: 11px;
            color: #475569;
            margin: 0 0 18px 0;
            text-align: right;
        }

        .footer {
            text-align: center;
            padding-top: 18px;
            margin-top: 10px;
            border-top: 1px solid #bae6fd;
            font-size: 14px;
            font-weight: bold;
            color: #0369a1;
            direction: rtl;
        }
    </style>
</head>
<body dir="rtl">
    <table class="shell" dir="rtl">
        <tr>
            <td class="shell-pad" align="center">
                <table class="card-wrap" dir="rtl">
                    <tr>
                        <td>
                            <table class="card" dir="rtl">
                                <tr>
                                    <td class="card-body" style="border: none;">
                                        <div class="header-block">
                                            <table class="header-row layout-ltr" dir="ltr">
                                                <tr>
                                                    <td class="header-logo-cell">
                                                        <img src="{{ $headerLogoSrc }}" alt="" class="header-logo-img"/>
                                                    </td>
                                                    <td class="header-text-cell">
                                                        <div class="company-name">{{ $companyName ?: $ar('شركة النقل') }}</div>
                                                        <div class="doc-title">{{ $ar('فاتورة') }}</div>
                                                        <p class="meta-subtle">{{ $ar('تاريخ ووقت الإنشاء') }}: {{ $generatedAt }}</p>
                                                    </td>
                                                </tr>
                                            </table>
                                        </div>

                                        <table class="meta-grid layout-ltr" dir="ltr">
                                            <tr>
                                                <td>
                                                    <span class="label">{{ $ar('رقم الفاتورة') }}</span>
                                                    <span class="value">{{ $invoiceNumber }}</span>
                                                </td>
                                                <td>
                                                    <span class="label">{{ $ar('التاريخ') }}</span>
                                                    <span class="value">{{ $invoiceDate }}</span>
                                                </td>
                                            </tr>
                                        </table>

                                        <p class="section-heading">{{ $ar('بيانات العميل والمركبة') }}</p>
                                        <table class="erp-table layout-ltr" dir="ltr">
                                            <thead>
                                                <tr>
                                                    <th class="col-label">{{ $ar('البيان') }}</th>
                                                    <th>{{ $ar('القيمة') }}</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <tr>
                                                    <td class="col-label">{{ $ar('العميل') }}</td>
                                                    <td>{{ $customerName }}</td>
                                                </tr>
                                                <tr>
                                                    <td class="col-label">{{ $ar('المركبة') }}</td>
                                                    <td>{{ $vehicleLabel }}</td>
                                                </tr>
                                                <tr>
                                                    <td class="col-label">{{ $ar('السائق') }}</td>
                                                    <td>{{ $driverName }}</td>
                                                </tr>
                                            </tbody>
                                        </table>

                                        <p class="section-heading">{{ $ar('تفاصيل الفاتورة') }}</p>
                                        <table class="figures-table layout-ltr" dir="ltr">
                                            <thead>
                                                <tr>
                                                    <th>{{ $ar('اجار النقل') }}</th>
                                                    <th>{{ $ar('المصاريف') }}</th>
                                                    <th>{{ $ar('صافي الربح') }}</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <tr>
                                                    <td>{!! $moneyHtml((float) $transportPrice) !!}</td>
                                                    <td>{!! $moneyHtml((float) $expensesAmount) !!}</td>
                                                    <td>{!! $moneyHtml((float) $netProfit) !!}</td>
                                                </tr>
                                            </tbody>
                                        </table>

                                        <table class="summary-box" dir="rtl">
                                            <tr>
                                                <td>
                                                    <table class="summary-inner layout-ltr" dir="ltr">
                                                        <tr>
                                                            <td class="sum-label">{{ $ar('اجار النقل') }}</td>
                                                            <td class="sum-value">{!! $moneyHtml((float) $transportPrice) !!}</td>
                                                        </tr>
                                                        <tr>
                                                            <td class="sum-label">{{ $ar('المصاريف') }}</td>
                                                            <td class="sum-value">{!! $moneyHtml((float) $expensesAmount) !!}</td>
                                                        </tr>
                                                        <tr class="profit-row">
                                                            <td class="sum-label">{{ $ar('صافي الربح') }}</td>
                                                            <td class="sum-value">{!! $moneyHtml((float) $netProfit) !!}</td>
                                                        </tr>
                                                        <tr>
                                                            <td class="sum-label">{{ $ar('المدفوع') }}</td>
                                                            <td class="sum-value">{!! $moneyHtml((float) $paidAmount) !!}</td>
                                                        </tr>
                                                        <tr>
                                                            <td class="sum-label">{{ $ar('المتبقي') }}</td>
                                                            <td class="sum-value">{!! $moneyHtml((float) $remainAmount) !!}</td>
                                                        </tr>
                                                    </table>
                                                </td>
                                            </tr>
                                        </table>

                                        <table class="grand-total-wrap layout-ltr" dir="ltr">
                                            <tr>
                                                <td class="grand-label">{{ $ar('إجمالي الفاتورة') }}</td>
                                                <td class="grand-value">{!! $moneyHtml((float) $invoiceTotal) !!}</td>
                                            </tr>
                                        </table>

                                        <p class="meta-subtle" style="margin-top: -6px;">
                                            {{ $ar('الحالة') }}: {{ $status ?: '—' }}
                                        </p>

                                        @if($currencyName)
                                            <p class="currency-hint">{{ $ar('العملة') }}: {{ $currencyName }}</p>
                                        @endif

                                        <div class="notes-box">
                                            <p class="notes-title">{{ $ar('ملاحظات') }}</p>
                                            <p class="notes-body">{{ $notesText }}</p>
                                        </div>

                                        <div class="footer">{{ $ar('شكراً لتعاملكم معنا') }}</div>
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
