<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Releve de factures - {{ $reference }}</title>
    <style>
        * { -webkit-print-color-adjust: exact; print-color-adjust: exact; }
        body { font-family: "Times New Roman", serif; font-size: 13px; color: #000; margin: 0; }
        table { width: 100%; border-collapse: collapse; }
        td, th { padding: 5px; vertical-align: top; }
        p { margin: 0 0 4px 0; }
        .text-right { text-align: right; }
        .text-center { text-align: center; }
        .title { font-size: 30px; font-weight: bold; color: #555; text-transform: uppercase; }
        .main-table th, .main-table td { border: 1px solid #000; }
        .main-table thead th { background: #eee; }
        .block { border: 1px solid #000; padding: 8px; }
        .muted { color: #555; }
        .mt-10 { margin-top: 10px; }
        .mt-16 { margin-top: 16px; }
        .w-50 { width: 50%; }
        .totals-row td { font-weight: bold; }
        thead { display: table-header-group; }
        tfoot { display: table-row-group; }
        tr { page-break-inside: avoid; }
        .tva-recap {
            width: auto;
            min-width: 55%;
            border-collapse: collapse;
            margin: 8px 0;
            font-size: 11px;
            page-break-inside: avoid;
        }
        .tva-recap th,
        .tva-recap td {
            border: 1px solid #444;
            padding: 4px 8px;
            text-align: right;
            white-space: nowrap;
        }
        .tva-recap th {
            font-weight: 700;
            text-transform: uppercase;
            font-size: 10px;
            letter-spacing: .3px;
            border-bottom: 2px solid #000;
        }
        .tva-recap .tva-left { text-align: left; }
        .tva-recap tfoot td { font-weight: 700; border-top: 2px solid #000; }
        @media print {
            @page {
                size: A4 portrait;
                margin: 12mm;
                @bottom-center {
                    content: "www.simplexgestion.tn";
                    font-size: 10px;
                    color: #333;
                }
            }
        }
    </style>
</head>
<body>
<table>
    <tr>
        <td class="w-50">
        </td>
        <td class="w-50 text-right">
            <p class="title">Relevé de factures</p>
            <p><strong>Réf.:</strong> {{ $reference }}</p>
            <p><strong>Édité le:</strong> {{ @format_date($edition_date) }}</p>
            <p><strong>Période:</strong> du {{ @format_date($period_start) }} au {{ @format_date($period_end) }}</p>
        </td>
    </tr>
</table>

<table class="mt-10">
    <tr>
        <td class="w-50">
            <p><strong>{{ $business->name ?? '' }}</strong></p>
            @if(!empty($business) && !empty($business->business_address))
                <p>{!! nl2br(e($business->business_address)) !!}</p>
            @endif
            @if(!empty($business) && !empty($business->mobile))
                <p>Telephone: {{ $business->mobile }}</p>
            @endif
            @if(!empty($business) && !empty($business->tax_number_1))
                <p>M.F: {{ $business->tax_number_1 }}</p>
            @endif
        </td>
        <td class="w-50">
            <div class="block">
                <p><strong>Code client:</strong> {{ $contact->contact_id ?? ('C'.$contact->id) }}</p>
                <p><strong>Client:</strong> {{ $contact->supplier_business_name ?? $contact->name }}</p>
                <p><strong>M.F:</strong> {{ $contact->tax_number ?? '-' }}</p>
                <p><strong>Téléphone:</strong> {{ $contact->mobile ?? '-' }}</p>
            </div>
        </td>
    </tr>
</table>

<table class="main-table mt-16">
    <thead>
        <tr>
            <th>Date</th>
            <th>N° facture</th>
            <th class="text-right">Total HT</th>
            <th class="text-right">TVA</th>
            @if($has_timbre_column)
                <th class="text-right">Timbre</th>
            @endif
            <th class="text-right">Total TTC</th>
            <th class="text-right">Réglé</th>
            <th class="text-right">Reste à payer</th>
        </tr>
    </thead>
    <tbody>
        @foreach($sales as $sale)
            @php
                $paid = $sale->payment_lines->sum(function ($payment) {
                    return (int) $payment->is_return === 1 ? -1 * (float) $payment->amount : (float) $payment->amount;
                });
                $due = (float) $sale->final_total - $paid;
            @endphp
            <tr>
                <td>{{ @format_date($sale->transaction_date) }}</td>
                <td>{{ $sale->invoice_no }}</td>
                <td class="text-right">@format_currency($sale->total_before_tax)</td>
                <td class="text-right">@format_currency($sale->tax_amount)</td>
                @if($has_timbre_column)
                    <td class="text-right">@format_currency($timbre_by_sale[$sale->id] ?? 0)</td>
                @endif
                <td class="text-right">@format_currency($sale->final_total)</td>
                <td class="text-right">@format_currency($paid)</td>
                <td class="text-right">@format_currency($due)</td>
            </tr>
        @endforeach
        <tr class="totals-row">
            <td colspan="2">TOTAL</td>
            <td class="text-right">@format_currency($total_ht)</td>
            <td class="text-right">@format_currency($total_tva)</td>
            @if($has_timbre_column)
                <td class="text-right">@format_currency($total_timbre)</td>
            @endif
            <td class="text-right">@format_currency($total_ttc)</td>
            <td class="text-right">@format_currency($total_paid)</td>
            <td class="text-right">@format_currency($total_due)</td>
        </tr>
    </tbody>
</table>

<div class="mt-16">
    @if(!empty($tax_details))
        <table class="tva-recap">
            <thead>
            <tr>
                <th class="tva-left">Taux de TVA</th>
                <th>Base HT</th>
                <th>Montant TVA</th>
                <th>Total TTC</th>
            </tr>
            </thead>
            <tbody>
            @foreach($tax_details as $detail)
                <tr>
                    <td class="tva-left">{{ rtrim(rtrim(number_format($detail['rate'], 2, '.', ''), '0'), '.') }} %</td>
                    <td>@format_currency($detail['base'])</td>
                    <td>@format_currency($detail['tax'])</td>
                    <td>@format_currency($detail['base'] + $detail['tax'])</td>
                </tr>
            @endforeach
            </tbody>
        </table>
    @endif
    <p><strong>Nombre de factures:</strong> {{ count($sales) }}</p>
    <p><strong>Reste a payer sur ces factures:</strong> @format_currency($total_due)</p>
    <small class="muted" style="font-size: 10px;text-align: center">Ce document est un recapitulatif et ne remplace pas les factures originales.</small>
</div>
</body>
</html>

