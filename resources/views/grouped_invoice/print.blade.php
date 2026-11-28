<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>{{ $invoice_no }}</title>
    <style>
        @page {
            size: A4;
            margin: 15mm 10mm 20mm 10mm;
        }
        * {
            box-sizing: border-box;
        }
        body {
            font-family: 'DejaVu Sans', 'Helvetica Neue', Helvetica, Arial, sans-serif;
            font-size: 10pt;
            line-height: 1.4;
            color: #333;
            margin: 0;
            padding: 0;
        }
        .invoice-container {
            width: 100%;
        }
        .header {
            display: flex;
            justify-content: space-between;
            margin-bottom: 20px;
            border-bottom: 2px solid #2c3e50;
            padding-bottom: 10px;
        }
        .header-left {
            flex: 1;
        }
        .header-right {
            text-align: right;
            min-width: 280px;
        }
        .company-name {
            font-size: 22pt;
            font-weight: bold;
            color: #2c3e50;
            margin: 0 0 5px 0;
        }
        .company-details {
            font-size: 8pt;
            color: #666;
            line-height: 1.5;
        }
        .invoice-title {
            font-size: 18pt;
            font-weight: bold;
            color: #2c3e50;
            margin: 0 0 10px 0;
        }
        .invoice-meta {
            font-size: 9pt;
            line-height: 1.8;
        }
        .invoice-meta strong {
            display: inline-block;
            width: 100px;
        }
        .parties {
            display: flex;
            justify-content: space-between;
            margin-bottom: 20px;
            gap: 20px;
        }
        .party-box {
            flex: 1;
            border: 1px solid #ddd;
            padding: 10px;
            background: #fafafa;
        }
        .party-label {
            font-size: 8pt;
            font-weight: bold;
            color: #2c3e50;
            text-transform: uppercase;
            margin-bottom: 5px;
            border-bottom: 1px solid #ddd;
            padding-bottom: 3px;
        }
        .party-content {
            font-size: 9pt;
            line-height: 1.6;
        }
        .party-content strong {
            font-size: 10pt;
        }
        .items-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 15px;
            font-size: 9pt;
        }
        .items-table th,
        .items-table td {
            border: 1px solid #ddd;
            padding: 6px 4px;
            text-align: left;
            vertical-align: top;
        }
        .items-table th {
            background: #2c3e50;
            color: white;
            font-weight: bold;
            text-align: center;
        }
        .items-table td.text-right {
            text-align: right;
        }
        .items-table td.text-center {
            text-align: center;
        }
        .items-table tbody tr:nth-child(even) {
            background: #f9f9f9;
        }
        .items-table .product-name {
            font-weight: 500;
        }
        .items-table .invoice-ref {
            font-size: 8pt;
            color: #666;
        }
        .totals-box {
            width: 350px;
            margin-left: auto;
            border: 1px solid #ddd;
        }
        .totals-row {
            display: flex;
            justify-content: space-between;
            padding: 6px 12px;
            border-bottom: 1px solid #eee;
            font-size: 9pt;
        }
        .totals-row:last-child {
            border-bottom: none;
        }
        .totals-row.total {
            background: #2c3e50;
            color: white;
            font-weight: bold;
            font-size: 10pt;
        }
        .totals-row.due {
            background: #e74c3c;
            color: white;
            font-weight: bold;
            font-size: 10pt;
        }
        .totals-label {
            text-align: left;
        }
        .totals-value {
            text-align: right;
            min-width: 100px;
        }
        .tax-breakdown {
            margin-bottom: 15px;
        }
        .tax-breakdown table {
            width: 100%;
            border-collapse: collapse;
            font-size: 9pt;
        }
        .tax-breakdown th,
        .tax-breakdown td {
            border: 1px solid #ddd;
            padding: 5px 8px;
            text-align: center;
        }
        .tax-breakdown th {
            background: #2c3e50;
            color: white;
        }
        .tax-breakdown td:first-child {
            text-align: left;
        }
        .payment-methods {
            margin-top: 15px;
        }
        .payment-methods table {
            width: 100%;
            border-collapse: collapse;
            font-size: 9pt;
        }
        .payment-methods th,
        .payment-methods td {
            border: 1px solid #ddd;
            padding: 5px 8px;
            text-align: center;
        }
        .payment-methods th {
            background: #2c3e50;
            color: white;
        }
        .payment-methods td:first-child {
            text-align: left;
        }
        .footer {
            margin-top: 30px;
            padding-top: 15px;
            border-top: 1px solid #ddd;
            text-align: center;
            font-size: 8pt;
            color: #666;
        }
        .footer a {
            color: #2c3e50;
            text-decoration: none;
        }
        .no-print {
            display: none;
        }
        @media print {
            .no-print {
                display: none !important;
            }
        }
    </style>
</head>
<body>
    <div class="invoice-container">
        <div class="header">
            <div class="header-left">
                <div class="company-name">{{ $business_name }}</div>
                <div class="company-details">
                    @if(!empty($business_address)){{ $business_address }}<br>@endif
                    @if(!empty($business_city) || !empty($business_state) || !empty($business_country))
                        {{ implode(', ', array_filter([$business_city, $business_state, $business_country])) }}<br>
                    @endif
                    @if(!empty($business_phone))@lang('contact.mobile'): {{ $business_phone }}<br>@endif
                    @if(!empty($business_email))Email: {{ $business_email }}<br>@endif
                    @if(!empty($business_vat))@lang('contact.tax_no'): {{ $business_vat }}<br>@endif
                    @if(!empty($business_rc))@lang('lang_v1.rc_number'): {{ $business_rc }}<br>@endif
                    @if(!empty($business_rib))@lang('lang_v1.rib'): {{ $business_rib }}@endif
                </div>
            </div>
            <div class="header-right">
                <div class="invoice-title">@lang('lang_v1.grouped_invoice')</div>
                <div class="invoice-meta">
                    <strong>@lang('sale.invoice_no'):</strong> {{ $invoice_no }}<br>
                    <strong>@lang('messages.date'):</strong> {{ $invoice_date }}<br>
                    @if(!empty($due_date))
                        <strong>@lang('purchase.due_date'):</strong> {{ $due_date }}<br>
                    @endif
                    <strong>@lang('sale.location'):</strong> {{ $business_location->name }}
                </div>
            </div>
        </div>

        <div class="parties">
            <div class="party-box">
                <div class="party-label">@lang('lang_v1.from') / @lang('lang_v1.seller')</div>
                <div class="party-content">
                    <strong>{{ $business_name }}</strong><br>
                    @if(!empty($business_address)){{ $business_address }}<br>@endif
                    @if(!empty($business_city) || !empty($business_state) || !empty($business_country))
                        {{ implode(', ', array_filter([$business_city, $business_state, $business_country])) }}<br>
                    @endif
                    @if(!empty($business_vat))@lang('contact.tax_no'): {{ $business_vat }}<br>@endif
                    @if(!empty($business_rc))@lang('lang_v1.rc_number'): {{ $business_rc }}@endif
                </div>
            </div>
            <div class="party-box">
                <div class="party-label">@lang('lang_v1.to') / @lang('lang_v1.customer')</div>
                <div class="party-content">
                    <strong>{{ $customer_name }}</strong><br>
                    @if(!empty($customer_address)){{ $customer_address }}<br>@endif
                    @if(!empty($customer_city) || !empty($customer_state) || !empty($customer_country))
                        {{ implode(', ', array_filter([$customer_city, $customer_state, $customer_country])) }}<br>
                    @endif
                    @if(!empty($customer_phone))@lang('contact.mobile'): {{ $customer_phone }}<br>@endif
                    @if(!empty($customer_vat))@lang('contact.tax_no'): {{ $customer_vat }}<br>@endif
                    @if(!empty($customer_rc))@lang('lang_v1.rc_number'): {{ $customer_rc }}@endif
                </div>
            </div>
        </div>

        <div class="tax-breakdown no-print" style="display: none;">
            @if(!empty($line_taxes))
                <table>
                    <thead>
                        <tr>
                            <th>@lang('lang_v1.tax_rate')</th>
                            <th>@lang('lang_v1.base_ht')</th>
                            <th>@lang('lang_v1.montant_tva')</th>
                            <th>@lang('lang_v1.total_ttc')</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($line_taxes as $tax_name => $tax_data)
                            <tr>
                                <td>{{ $tax_name }} ({{ $tax_data['rate'] }}%)</td>
                                <td class="text-right"><span class="display_currency" data-currency_symbol="true">{{ $tax_data['base'] }}</span></td>
                                <td class="text-right"><span class="display_currency" data-currency_symbol="true">{{ $tax_data['amount'] }}</span></td>
                                <td class="text-right"><span class="display_currency" data-currency_symbol="true">{{ $tax_data['ttc'] }}</span></td>
                            </tr>
                        @endforeach
                        <tr style="font-weight: bold;">
                            <td>@lang('lang_v1.total_tva')</td>
                            <td class="text-right"><span class="display_currency" data-currency_symbol="true">{{ array_sum(array_column($line_taxes, 'base')) }}</span></td>
                            <td class="text-right"><span class="display_currency" data-currency_symbol="true">{{ $total_tva }}</span></td>
                            <td class="text-right"><span class="display_currency" data-currency_symbol="true">{{ array_sum(array_column($line_taxes, 'ttc')) }}</span></td>
                        </tr>
                    </tbody>
                </table>
            @endif
        </div>

        <table class="items-table">
            <thead>
                <tr>
                    <th style="width: 4%;">#</th>
                    <th style="width: 35%;">@lang('product.product_name')</th>
                    <th style="width: 8%;">@lang('sale.qty')</th>
                    <th style="width: 12%;">@lang('sale.unit_price')</th>
                    <th style="width: 10%;">@lang('sale.discount')</th>
                    <th style="width: 8%;">@lang('lang_v1.tax_rate')</th>
                    <th style="width: 12%;">@lang('sale.subtotal')</th>
                    <th style="width: 11%;">@lang('sale.invoice_no')</th>
                </tr>
            </thead>
            <tbody>
                @foreach($lines as $line)
                    <tr>
                        <td class="text-center">{{ $loop->iteration }}</td>
                        <td class="product-name">
                            {{ $line['product_name'] }}
                            @if(!empty($line['variation_name']))
                                <br><small>- {{ $line['variation_name'] }}</small>
                            @endif
                        </td>
                        <td class="text-center">{{ @format_quantity($line['quantity']) }}</td>
                        <td class="text-right"><span class="display_currency" data-currency_symbol="true">{{ $line['unit_price'] }}</span></td>
                        <td class="text-right">
                            @if($line['line_discount'] > 0)
                                <span class="display_currency" data-currency_symbol="true">{{ $line['line_discount'] }}</span>
                            @else
                                -
                            @endif
                        </td>
                        <td class="text-center">
                            @if($line['tax_rate'] > 0)
                                {{ $line['tax_rate'] }}%
                            @else
                                -
                            @endif
                        </td>
                        <td class="text-right"><span class="display_currency" data-currency_symbol="true">{{ $line['line_total'] }}</span></td>
                        <td class="invoice-ref">{{ $line['invoice_ref'] }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>

        <div class="totals-box">
            <div class="totals-row">
                <span class="totals-label">@lang('purchase.net_total_amount')</span>
                <span class="totals-value"><span class="display_currency" data-currency_symbol="true">{{ $subtotal_exc_tax }}</span></span>
            </div>
            @if($total_line_discount > 0)
                <div class="totals-row">
                    <span class="totals-label">@lang('sale.total_discount')</span>
                    <span class="totals-value"><b>(-)</b> <span class="display_currency" data-currency_symbol="true">{{ $total_line_discount }}</span></span>
                </div>
            @endif
            @if(!empty($line_taxes))
                @foreach($line_taxes as $tax_name => $tax_data)
                    <div class="totals-row">
                        <span class="totals-label">{{ $tax_name }} ({{ $tax_data['rate'] }}%)</span>
                        <span class="totals-value"><b>(+)</b> <span class="display_currency" data-currency_symbol="true">{{ $tax_data['amount'] }}</span></span>
                    </div>
                @endforeach
            @endif
            @if($tax_amount > 0)
                <div class="totals-row">
                    <span class="totals-label">@lang('lang_v1.timbre_fiscal')</span>
                    <span class="totals-value"><b>(+)</b> <span class="display_currency" data-currency_symbol="true">{{ $tax_amount }}</span></span>
                </div>
            @endif
            @if($discount > 0)
                <div class="totals-row">
                    <span class="totals-label">@lang('lang_v1.discount') {{ $discount_type == 'percentage' ? '('.$discount.'%)' : '' }}</span>
                    <span class="totals-value"><b>(-)</b> <span class="display_currency" data-currency_symbol="true">{{ $discount }}</span></span>
                </div>
            @endif
            @if($shipping > 0)
                <div class="totals-row">
                    <span class="totals-label">@lang('purchase.additional_shipping_charges')</span>
                    <span class="totals-value"><b>(+)</b> <span class="display_currency" data-currency_symbol="true">{{ $shipping }}</span></span>
                </div>
            @endif
            <div class="totals-row total">
                <span class="totals-label">@lang('sale.total_amount')</span>
                <span class="totals-value"><span class="display_currency" data-currency_symbol="true">{{ $total }}</span></span>
            </div>
            <div class="totals-row">
                <span class="totals-label">@lang('sale.total_paid')</span>
                <span class="totals-value"><b>(-)</b> <span class="display_currency" data-currency_symbol="true">{{ $total_paid }}</span></span>
            </div>
            <div class="totals-row due">
                <span class="totals-label">@lang('lang_v1.sell_due')</span>
                <span class="totals-value"><span class="display_currency" data-currency_symbol="true">{{ $total_due }}</span></span>
            </div>
        </div>

        @if(!empty($payment_methods))
            <div class="payment-methods">
                <table>
                    <thead>
                        <tr>
                            <th>@lang('lang_v1.payment_methods')</th>
                            <th>@lang('sale.amount')</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($payment_methods as $method => $amount)
                            <tr>
                                <td>{{ $payment_types[$method] ?? $method }}</td>
                                <td class="text-right"><span class="display_currency" data-currency_symbol="true">{{ $amount }}</span></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif

        <div class="footer">
            <p>{{ $business_website ?: 'www.simplexgestion.tn' }}</p>
            <p>@lang('lang_v1.thank_you_for_business')</p>
        </div>
    </div>
</body>
</html>