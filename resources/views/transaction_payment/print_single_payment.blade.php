<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title }} — {{ $payment->payment_ref_no }}</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }
        :root { --ink:#111827; --soft:#374151; --muted:#6b7280; --line:#e5e7eb; --head:#f3f4f6; --accent:#1f3a5f; }

        body { font-family: 'Inter', Arial, sans-serif; color: var(--ink); background: #e5e7eb;
            font-size: 12px; line-height: 1.5; padding: 24px 12px; }
        /*.page { max-width: 794px; margin: 0 auto; background: #fff; padding: 36px 44px 28px;
            border-top: 5px solid var(--accent); box-shadow: 0 2px 12px rgba(0,0,0,.12); }*/

        /* Header */
        .top { display: flex; justify-content: space-between; gap: 24px; padding-bottom: 18px;
           /* border-bottom: 1px solid var(--line); */}
        .logo { max-height: 52px; max-width: 150px; display: block; margin-bottom: 8px; }
        .biz-name { font-size: 15px; font-weight: 700; }
        .biz-sub { font-size: 10.5px; color: var(--muted); margin-top: 2px; }
        .doc { text-align: right; }
        .doc-title { font-size: 20px; font-weight: 700; color: var(--accent); text-transform: uppercase; letter-spacing: .5px; }
        .doc-no { font-size: 13px; font-weight: 600; margin-top: 4px; }
        .doc-date { font-size: 11px; color: var(--muted); margin-top: 2px; }

        /* Two info blocks */
        .info { display: grid; grid-template-columns: 1fr 1fr; gap: 28px;  }
        .block-title { font-size: 9.5px; font-weight: 700; color: var(--muted); text-transform: uppercase;
            letter-spacing: 1px; padding-bottom: 5px; margin-bottom: 8px; border-bottom: 1px solid var(--line); }
        .party-name { font-size: 13px; font-weight: 600; margin-bottom: 2px; }
        .party-line { font-size: 11px; color: var(--soft); }
        .kv { width: 100%; border-collapse: collapse; }
        .kv td { padding: 3px 0; font-size: 11px; vertical-align: top; }
        .kv td:first-child { color: var(--muted); width: 45%; padding-right: 8px; }
        .kv td:last-child { font-weight: 500; }

        /* Lines table */
        table.lines { width: 100%; border-collapse: collapse; margin-top: 4px; }
        .lines th { background: var(--head); font-size: 9.5px; text-transform: uppercase; letter-spacing: .7px;
            color: var(--soft); text-align: left; padding: 8px 10px; border-top: 1px solid var(--line);
            border-bottom: 1px solid var(--line); }
        .lines td { padding: 9px 10px; border-bottom: 1px solid var(--line); font-size: 11.5px; }
        .lines .num { text-align: right; white-space: nowrap; }

        /* Total + signature row */
        .bottom { display: flex; justify-content: space-between; align-items: stretch; gap: 28px; margin-top: 18px; }
        .sign-box { width: 300px; min-height: 90px; border: 1px solid var(--line); border-radius: 3px; padding: 7px 10px;
            font-size: 9.5px; color: var(--muted); text-transform: uppercase; letter-spacing: .7px; }
        .total { min-width: 280px; align-self: flex-start; display: flex; justify-content: space-between; align-items: center;
            padding: 10px 14px; border-top: 2px solid var(--accent); border-bottom: 2px solid var(--accent); }
        .total .lbl { font-size: 10.5px; text-transform: uppercase; letter-spacing: .8px; font-weight: 600; color: var(--soft); }
        .total .val { font-size: 18px; font-weight: 700; color: var(--ink); }
        /* Style spécifique pour le solde */
        .summary-wrapper {
            min-width: 280px;
            display: flex;
            flex-direction: column;
            gap: 6px;
        }

        .solde-box {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 6px 14px;
            background: #f9fafb;
            border: 1px solid var(--line);
            border-radius: 3px;
        }
        .solde-box .lbl { font-size: 10px; text-transform: uppercase; font-weight: 600; color: var(--muted); }
        .solde-box .val { font-size: 12px; font-weight: 700; color: var(--soft); }
        @media print {
            @page { size: A4 portrait; margin: 12mm; }
            body { background: #fff; padding: 0; }
            .page { max-width: 100%; box-shadow: none; padding: 8px 4px 0; }
            .lines th { print-color-adjust: exact; -webkit-print-color-adjust: exact; }
            .lines tr, .bottom { page-break-inside: avoid; }
        }
    </style>
</head>
<body>
<div class="page">

    {{-- HEADER --}}
    <div class="top">
        <div>
            @if(!empty($business->logo) && file_exists(public_path('uploads/business_logos/'.$business->logo)))
                <img class="logo" src="{{ asset('uploads/business_logos/'.$business->logo) }}" alt="">
            @endif
            <div class="biz-name">{{ $business->name }}</div>
            <div class="biz-sub">
                @if(!empty($location))
                    {{ implode(', ', array_filter([$location->landmark, $location->city, $location->state],function ($el){ return !empty($el);})) }}
                @endif
            </div>
            @if(!empty($business->tax_number_1))
                <div class="biz-sub">M.F: {{ $business->tax_number_1 }}</div>
            @endif
        </div>
        <div class="doc">
            <div class="doc-title">{{ $title }}</div>
            <div class="doc-no">N° {{ $payment->payment_ref_no ?? '—' }}</div>
            <div class="doc-date">{{ @format_datetime($payment->paid_on) }}</div>
        </div>
    </div>

    {{-- PARTY | PAYMENT DETAILS --}}
    <div class="info">
        <div>
            <div class="block-title">
                @if(!empty($transaction) && $transaction->type == 'payroll')
                    @lang('lang_v1.payroll_for')
                @else
                    {{ $received ? 'Reçu de' : 'Payé à' }}
                @endif
            </div>
            @if(!empty($transaction) && $transaction->type == 'payroll' && !empty($transaction->transaction_for))
                <div class="party-name">{{ $transaction->transaction_for->user_full_name }}</div>
            @elseif(!empty($contact))
                <div class="party-name">{{ $contact->type=='individual'? $contact->name : $contact->supplier_business_name }}</div>
                @if(!empty($contact->contact_address))
                    <div class="party-line">{!! $contact->contact_address !!}</div>
                @endif
                @if(!empty($contact->tax_number))
                    <div class="party-line">@lang('contact.tax_no') : {{ $contact->tax_number }}</div>
                @endif
                @if(!empty($contact->mobile))
                    <div class="party-line">Tél : {{ $contact->mobile }}</div>
                @endif
            @else
                <div class="party-line">—</div>
            @endif
        </div>
        <div>
            <div class="block-title">Détails du règlement</div>
            <table class="kv">
                <tr><td>Date</td><td>{{ @format_datetime($payment->paid_on) }}</td></tr>
                @foreach($method_rows as $row)
                    <tr><td>{{ $row[0] }}</td><td>{{ $row[1] }}</td></tr>
                @endforeach
            </table>
        </div>
    </div>

    {{-- DOCUMENTS SETTLED --}}
    <table class="lines">
        <thead>
        <tr>
            <th>Type</th>
            <th>Référence</th>
            <th>Date</th>
            <th class="num">Total</th>
            <th class="num">Montant réglé</th>
        </tr>
        </thead>
        <tbody>
        @foreach($lines as $l)
            <tr>
                <td>{{ $l['type'] }}</td>
                <td>{{ $l['ref'] }}</td>
                <td>@if(!empty($l['date'])){{ @format_date($l['date']) }}@else — @endif</td>
                <td class="num">@if(!is_null($l['total']))@format_currency($l['total'])@else — @endif</td>
                <td class="num"><strong>@format_currency($l['amount'])</strong></td>
            </tr>
        @endforeach
        </tbody>
    </table>
    @if(!empty($payment->note))
        <div class="note"><strong>Note :</strong> {{ $payment->note }}</div>
    @endif
    <div class="bottom">
        <div class="sign-box">Cachet et signature</div>
        <div class="summary-wrapper">
        <div class="total">
            <div class="lbl">{{ $received ? 'Total reçu' : 'Total payé' }}</div>
            <div class="val">@format_currency($payment->amount)</div>
        </div>
        @if(!empty($contact_due))
            <div class="solde-box">
                <span class="lbl">Solde restant :</span>
                <span class="val">@format_currency($contact_due)</span>
            </div>
        @endif
    </div>
    </div>

</div>
</body>
</html>