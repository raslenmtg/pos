{{--
    resources/views/sale_pos/receipts/delivery_note.blade.php  (BL; the bordereau view receives the same variables)
    Expects:
      $receipt_details : from TransactionUtil::getReceiptDetails() (built with $layout->toInvoiceLayout())
      $layout          : App\DeliveryLayout (stored or defaults)
      $balance         : null, or ['previous' => '...', 'current' => '...'] already formatted
--}}
@php
    $show_prices = (bool) $layout->show_prices;
    $has_line_discount = $show_prices && $layout->setting('show_discount') && !empty($receipt_details->total_line_discount);
    $total_qty = collect($receipt_details->lines)->sum(function ($l) { return (float) ($l['quantity_uf'] ?? 0); });
@endphp
        <!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Bon de livraison n°:{{ $receipt_details->invoice_no }}</title>
    <style>
        body { font-family: "Times New Roman", serif; font-size: 14px; color: #000; }
        table { width: 100%; border-collapse: collapse; }
        td, th { padding: 4px; vertical-align: top; }
        p { margin: 0 0 4px 0; }
        .text-right { text-align: right; }
        .text-center { text-align: center; }
        .font-30 { font-size: 30px; }
        .font-20 { font-size: 20px; }
        .font-17 { font-size: 17px; }
        .color-555 { color: #555; }
        .border th, .border td { border: 1px solid #000; }
        .small { font-size: 12px; color: #555; }
        .letterhead { width: 100%; max-height: 160px; object-fit: contain; }
        @media print {
            @page {
                @bottom-center { content: "www.simplexgestion.tn"; font-size: 10px; color: #333; }
            }
        }
    </style>
</head>
<body>
<table>
    <tr>
        <td style="width:50%; vertical-align:top;">
            @if(!$layout->show_letter_head && !empty($receipt_details->logo))
                <img src="{{ $receipt_details->logo }}" style="max-width: 380px; max-height: 120px; display:block;">
            @endif
        </td>
        <td style="width:50%; vertical-align:top;" class="text-right">
            <p class="font-30 color-555" style="margin:0 0 10px 0;"><b>Bon de livraison</b></p>
             @if($receipt_details->invoice_no) <p class="font-17">N°: {{ $receipt_details->invoice_no }}</p>@endif
            <p class="font-17">Date: {{ $receipt_details->invoice_date }}</p>
        </td>
    </tr>
    <td colspan="2" class="text-center">
    @if(!empty($receipt_details->header_text))
        <div>{!! $receipt_details->header_text !!}</div>
    @endif
        @for($i = 1; $i <= 5; $i++)
            @if(!empty($receipt_details->{'sub_heading_line'.$i}))
                <div>{{ $receipt_details->{'sub_heading_line'.$i} }}</div>
            @endif
        @endfor
    </td>
    <tr>
        {{-- ===== BUSINESS ===== --}}
        <td style="width:50%;">
            @if(!$layout->show_letter_head)

                @if(!empty($receipt_details->display_name))
                    <p class="font-20" style="font-weight:bold;">{{ $receipt_details->display_name }}</p>
                @endif

                {!! $receipt_details->address ?? '' !!}<br>
                {!! $receipt_details->contact ?? '' !!}
                    @if(!empty($receipt_details->tax_info1))
                        <div>{{ $receipt_details->tax_label1 }}: {{ $receipt_details->tax_info1 }}</div>
                    @endif
                @if(!empty($receipt_details->location_custom_fields))
                    @foreach(array_filter(array_map('trim', explode(',', $receipt_details->location_custom_fields))) as $custom_field)
                        <div>{{ $custom_field }}</div>
                    @endforeach
                @endif
                @if(!empty($receipt_details->website))<br>{{ $receipt_details->website }}@endif
            @endif
        </td>

        {{-- ===== CUSTOMER / SUPPLIER ===== --}}
        <td style="width:50%;">
            @if($layout->show_customer && !empty($receipt_details->customer_info))
                <strong>Client: </strong>{!! $receipt_details->customer_info !!}<br>
                @if($layout->setting('show_client_id') && !empty($receipt_details->client_id))
                    <strong>Code client:</strong> {{ $receipt_details->client_id }}<br>
                @endif
                @if($layout->setting('show_customer_tax_number') && !empty($receipt_details->customer_tax_number))
                    <strong>M.F:</strong> {{ $receipt_details->customer_tax_number }}<br>
                @endif
                @if(!empty($receipt_details->customer_custom_fields))
                    {!! $receipt_details->customer_custom_fields !!}<br>
                @endif
                @if($layout->show_reward_point && !empty($receipt_details->customer_rp_label))
                    <strong>{{ $receipt_details->customer_rp_label }}:</strong> {{ $receipt_details->customer_total_rp }}<br>
                @endif
            @endif
            @if($layout->setting('show_shipping_address') && !empty($receipt_details->shipping_address))
                <strong>@lang('lang_v1.shipping_address'):</strong> {!! $receipt_details->shipping_address !!}<br>
            @endif
            @if($layout->show_sales_person && !empty($receipt_details->sales_person))
                <strong>{{ $receipt_details->sales_person_label }}</strong> {{ $receipt_details->sales_person }}<br>
            @endif
            @if($layout->show_commission_agent && !empty($receipt_details->commission_agent))
                <strong>{{ $receipt_details->commission_agent_label }}</strong> {{ $receipt_details->commission_agent }}<br>
            @endif
        </td>
    </tr>
</table>

{{-- ===== PRODUCTS TABLE ===== --}}
<table class="border" style="margin-top:15px;">
    <thead>
    <tr>
        <th style="width:5%;" class="text-center">#</th>
        <th>Désignation</th>
        <th style="width:12%;" class="text-right">Qté</th>
        @if($show_prices)
            <th style="width:15%;" class="text-right">P.U TTC</th>
            @if($has_line_discount)
                <th style="width:12%;" class="text-right">Remise</th>
            @endif
            <th style="width:15%;" class="text-right">Sous-total</th>
        @endif
    </tr>
    </thead>
    <tbody>
    @foreach($receipt_details->lines as $line)
        <tr>
            <td class="text-center">{{ $loop->iteration }}</td>
            <td>
                @if($layout->show_image && !empty($line['image']))
                    <img src="{{ $line['image'] }}" style="height:40px; float:left; margin-right:6px;" alt="">
                @endif
                {{ $line['name'] }} {{ $line['product_variation'] ?? '' }} {{ $line['variation'] ?? '' }}
                @if($layout->show_sku && !empty($line['sub_sku']))<span class="small">({{ $line['sub_sku'] }})</span>@endif
                @if($layout->show_brand && !empty($line['brand']))<span class="small">- {{ $line['brand'] }}</span>@endif
                @if($layout->show_cat_code && !empty($line['cat_code']))<span class="small">- {{ $line['cat_code'] }}</span>@endif
                @if(!empty($line['sell_line_note']))<div class="small">{!! $line['sell_line_note'] !!}</div>@endif
                @if($layout->setting('show_product_description') && !empty($line['product_description']))<div class="small">{!! $line['product_description'] !!}</div>@endif
                @if(!empty($line['product_custom_fields']))<div class="small">{{ is_array($line['product_custom_fields']) ? implode(', ', array_filter($line['product_custom_fields'])) : $line['product_custom_fields'] }}</div>@endif
            </td>
            <td class="text-right">{{ $line['quantity'] }} {{ $line['units'] ?? '' }}</td>
            @if($show_prices)
                <td class="text-right">{{ $line['unit_price_before_discount'] ?? '' }}</td>
                @if($has_line_discount)
                    <td class="text-right">{{ $line['total_line_discount'] ?? '0.00' }}</td>
                @endif
                <td class="text-right">{{ $line['line_total'] ?? '' }}</td>
            @endif
        </tr>
    @endforeach
    </tbody>
</table>

{{-- ===== TOTALS / BALANCE ===== --}}
@if($show_prices || !empty($balance))
    <table style="margin-top:10px;">
        <tr>
            <td style="width:50%;">
                @if($layout->show_payments && $show_prices && !empty($receipt_details->payments))
                    <strong>Règlements :</strong>
                    <table class="border">
                        <thead>
                        <th>Mode</th>
                        <th>Montant réglé</th>
                        <th>Date</th>
                        </thead>
                        @foreach($receipt_details->payments as $payment)
                            <tr>
                                <td>{{ $payment['method'] }}</td>
                                <td >{{ $payment['amount'] }}</td>
                                <td>{{ $payment['date'] }}</td>
                            </tr>
                        @endforeach
                    </table>
                @endif

                @if($show_prices && $layout->setting('show_total_in_words') && !empty($receipt_details->total_in_words))
                    <p style="margin-top:6px;">Arrêté le présent document à la somme de : {{ $receipt_details->total_in_words }}.</p>
                @endif
                    @if(!empty($balance))
                        <p style="margin-top:3px;">ANCIEN SOLDE: {{ $balance['previous_due'] }}</p>
                        <p style="margin-top:3px;">NOUVEAU SOLDE: {{ $balance['all_due'] }}</p>
                    @endif

</td>
<td style="width:50%;">
<table class="border">
    @if($show_prices)
        <tr><td>Sous-total TTC</td><td class="text-right">{{ $receipt_details->subtotal }}</td></tr>
        @if(!empty($receipt_details->discount))
            <tr><td>{{ $receipt_details->discount_label }}</td><td class="text-right"> {{ $receipt_details->discount }}</td></tr>
        @endif
        @if(!empty($receipt_details->shipping_charges))
            <tr><td>{!! $receipt_details->shipping_charges_label !!}</td><td class="text-right">(+) {{ $receipt_details->shipping_charges }}</td></tr>
        @endif
        @if(!empty($receipt_details->tax))
            <tr><td>{!! $receipt_details->tax_label !!}</td><td class="text-right">(+) {{ $receipt_details->tax }}</td></tr>
        @endif
        <tr><td><strong>Total TTC</strong></td><td class="text-right"><strong>{{ $receipt_details->total }}</strong></td></tr>
    @endif

</table>
<table>
    @if($show_prices && $layout->show_total_payed)
        <p style="margin-top:5px;">TOTAL PAYÉ: {{ $receipt_details->total_paid }}</p>
    @endif
    @if($show_prices && $layout->show_total_due)
        <p style="margin-top:5px;">RESTE À PAYER: {{ $receipt_details->total_due }}</p>
    @endif
</table>
</td>
</tr>
</table>
@endif

@if(!empty($receipt_details->footer_text))
<div class="text-center" style="margin-top:12px;">{!! $receipt_details->footer_text !!}</div>
@endif

<br>
@if($layout->setting('show_received_by') || $layout->setting('show_signature'))
<table style="margin-top:15px;">
<tr>
<td style="width:60%;">
@if($layout->setting('show_received_by'))<strong>Reçu le :</strong>@endif
</td>
<td style="width:40%;" class="text-center">
@if($layout->setting('show_signature'))
    <div style="border-top:1px solid #000; margin-top:50px; padding-top:3px;">@lang('lang_v1.authorized_signatory')</div>
@endif
</td>
</tr>
</table>
@endif

</body>
</html>