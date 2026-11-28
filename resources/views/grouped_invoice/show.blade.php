<div class="modal-dialog modal-xl" role="document">
    <div class="modal-content">
        <div class="modal-header">
            <button type="button" class="close no-print" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
            <h4 class="modal-title" id="modalTitle"> @lang('lang_v1.grouped_invoice_details') (<b>@lang('sale.invoice_no'):</b> {{ $groupedInvoice->invoice_no }})
            </h4>
        </div>
        <div class="modal-body">
            <div class="row invoice-info">
                <div class="col-sm-4 invoice-col">
                    <address>
                        <strong>{{ $business_name }}</strong>
                        <br>
                        @if(!empty($business_address))
                            {{ $business_address }}
                        @endif
                        @if(!empty($business_city) || !empty($business_state) || !empty($business_country))
                            <br>{{ implode(', ', array_filter([$business_city, $business_state, $business_country])) }}
                        @endif
                        @if(!empty($business_phone))
                            <br>@lang('contact.mobile'): {{ $business_phone }}
                        @endif
                        @if(!empty($business_email))
                            <br>Email: {{ $business_email }}
                        @endif
                        @if(!empty($business_vat))
                            <br>@lang('contact.tax_no'): {{ $business_vat }}
                        @endif
                        @if(!empty($business_rc))
                            <br>@lang('lang_v1.rc_number'): {{ $business_rc }}
                        @endif
                    </address>
                </div>

                <div class="col-sm-4 invoice-col">
                    <address>
                        <strong>{{ $customer_name }}</strong>
                        @if(!empty($customer_address))
                            <br>{{ $customer_address }}
                        @endif
                        @if(!empty($customer_city) || !empty($customer_state) || !empty($customer_country))
                            <br>{{ implode(', ', array_filter([$customer_city, $customer_state, $customer_country])) }}
                        @endif
                        @if(!empty($customer_phone))
                            <br>@lang('contact.mobile'): {{ $customer_phone }}
                        @endif
                        @if(!empty($customer_email))
                            <br>Email: {{ $customer_email }}
                        @endif
                        @if(!empty($customer_vat))
                            <br>@lang('contact.tax_no'): {{ $customer_vat }}
                        @endif
                        @if(!empty($customer_rc))
                            <br>@lang('lang_v1.rc_number'): {{ $customer_rc }}
                        @endif
                    </address>
                </div>

                <div class="col-sm-4 invoice-col">
                    <b>@lang('sale.invoice_no'):</b> {{ $invoice_no }}<br/>
                    <b>@lang('messages.date'):</b> {{ $invoice_date }}<br/>
                    @if(!empty($due_date))
                        <b>@lang('purchase.due_date'):</b> {{ $due_date }}<br/>
                    @endif
                    <b>@lang('sale.location'):</b> {{ $business_location->name }}<br/>
                    <b>@lang('sale.payment_status'):</b> {{ $payment_statuses[$groupedInvoice->payment_status] ?? $groupedInvoice->payment_status }}
                </div>
            </div>

            <br>
            <div class="row">
                <div class="col-xs-12">
                    <div class="table-responsive">
                        <table class="table bg-gray">
                            <tr class="bg-green">
                                <th>#</th>
                                <th>@lang('sale.invoice_no')</th>
                                <th>@lang('messages.date')</th>
                                <th>@lang('sale.total_amount')</th>
                                <th>@lang('sale.total_paid')</th>
                                <th>@lang('lang_v1.sell_due')</th>
                                <th>@lang('sale.payment_status')</th>
                            </tr>
                            @php
                                $total_final = 0;
                                $total_paid = 0;
                                $total_due = 0;
                            @endphp
                            @foreach($sales as $sale)
                                <tr>
                                    <td>{{ $loop->iteration }}</td>
                                    <td>{{ $sale->invoice_no }}</td>
                                    <td>{{ @format_date($sale->transaction_date) }}</td>
                                    <td><span class="display_currency" data-currency_symbol="true">{{ $sale->final_total }}</span></td>
                                    <td><span class="display_currency" data-currency_symbol="true">{{ $sale->total_paid }}</span></td>
                                    <td><span class="display_currency" data-currency_symbol="true">{{ $sale->final_total - $sale->total_paid }}</span></td>
                                    <td>{{ $payment_statuses[$sale->payment_status] ?? $sale->payment_status }}</td>
                                </tr>
                                @php
                                    $total_final += $sale->final_total;
                                    $total_paid += $sale->total_paid;
                                    $total_due += ($sale->final_total - $sale->total_paid);
                                @endphp
                            @endforeach
                            <tr class="bg-gray font-17">
                                <td colspan="3"><strong>@lang('sale.total'):</strong></td>
                                <td><strong><span class="display_currency" data-currency_symbol="true">{{ $total_final }}</span></strong></td>
                                <td><strong><span class="display_currency" data-currency_symbol="true">{{ $total_paid }}</span></strong></td>
                                <td><strong><span class="display_currency" data-currency_symbol="true">{{ $total_due }}</span></strong></td>
                                <td></td>
                            </tr>
                        </table>
                    </div>
                </div>
            </div>

            <br>
            <div class="row">
                <div class="col-xs-12">
                    <div class="table-responsive">
                        <table class="table bg-gray">
                            <tr class="bg-green">
                                <th>#</th>
                                <th>@lang('product.product_name')</th>
                                <th>@lang('sale.qty')</th>
                                <th>@lang('sale.unit_price')</th>
                                <th class="no-print">@lang('sale.discount')</th>
                                <th>@lang('lang_v1.tax_rate')</th>
                                <th>@lang('sale.subtotal')</th>
                                <th>@lang('sale.invoice_no')</th>
                            </tr>
                            @php
                                $line_total_sum = 0;
                            @endphp
                            @foreach($lines as $line)
                                <tr>
                                    <td>{{ $loop->iteration }}</td>
                                    <td>
                                        {{ $line['product_name'] }}
                                        @if(!empty($line['variation_name']))
                                            - {{ $line['variation_name'] }}
                                        @endif
                                    </td>
                                    <td>{{ @format_quantity($line['quantity']) }}</td>
                                    <td><span class="display_currency" data-currency_symbol="true">{{ $line['unit_price'] }}</span></td>
                                    <td class="no-print">
                                        @if($line['line_discount'] > 0)
                                            <span class="display_currency" data-currency_symbol="true">{{ $line['line_discount'] }}</span>
                                        @else
                                            -
                                        @endif
                                    </td>
                                    <td>
                                        @if($line['tax_rate'] > 0)
                                            {{ $line['tax_rate'] }}%
                                        @else
                                            -
                                        @endif
                                    </td>
                                    <td><span class="display_currency" data-currency_symbol="true">{{ $line['line_total'] }}</span></td>
                                    <td>{{ $line['invoice_ref'] }}</td>
                                </tr>
                                @php
                                    $line_total_sum += $line['line_total'];
                                @endphp
                            @endforeach
                        </table>
                    </div>
                </div>
            </div>

            <br>
            <div class="row">
                <div class="col-xs-12 col-md-6 col-md-offset-6">
                    <div class="table-responsive">
                        <table class="table">
                            <tr class="@cannot('view_purchase_price') show_price_with_permission no-print @endcan">
                                <th>@lang('purchase.net_total_amount'):</th>
                                <td></td>
                                <td><span class="display_currency pull-right" data-currency_symbol="true">{{ $subtotal_exc_tax }}</span></td>
                            </tr>
                            @if($total_line_discount > 0)
                                <tr class="@cannot('view_purchase_price') show_price_with_permission no-print @endcan">
                                    <th>@lang('sale.total_discount'):</th>
                                    <td><b>(-)</b></td>
                                    <td><span class="display_currency pull-right" data-currency_symbol="true">{{ $total_line_discount }}</span></td>
                                </tr>
                            @endif
                            @if(!empty($line_taxes))
                                @foreach($line_taxes as $tax_name => $tax_data)
                                    <tr class="@cannot('view_purchase_price') show_price_with_permission no-print @endcan">
                                        <th>{{ $tax_name }} ({{ $tax_data['rate'] }}%):</th>
                                        <td><b>(+)</b></td>
                                        <td><span class="display_currency pull-right" data-currency_symbol="true">{{ $tax_data['amount'] }}</span></td>
                                    </tr>
                                @endforeach
                            @endif
                            @if($tax_amount > 0)
                                <tr class="@cannot('view_purchase_price') show_price_with_permission no-print @endcan">
                                    <th>@lang('lang_v1.timbre_fiscal'):</th>
                                    <td><b>(+)</b></td>
                                    <td><span class="display_currency pull-right" data-currency_symbol="true">{{ $tax_amount }}</span></td>
                                </tr>
                            @endif
                            @if($discount > 0)
                                <tr class="@cannot('view_purchase_price') show_price_with_permission no-print @endcan">
                                    <th>@lang('lang_v1.discount') {{ $groupedInvoice->discount_type == 'percentage' ? '('.$groupedInvoice->discount_amount.'%)' : '' }}:</th>
                                    <td><b>(-)</b></td>
                                    <td><span class="display_currency pull-right" data-currency_symbol="true">{{ $discount }}</span></td>
                                </tr>
                            @endif
                            @if($shipping > 0)
                                <tr class="@cannot('view_purchase_price') show_price_with_permission no-print @endcan">
                                    <th>@lang('purchase.additional_shipping_charges'):</th>
                                    <td><b>(+)</b></td>
                                    <td><span class="display_currency pull-right" data-currency_symbol="true">{{ $shipping }}</span></td>
                                </tr>
                            @endif
                            <tr class="@cannot('view_purchase_price') show_price_with_permission no-print @endcan">
                                <th>@lang('sale.total_amount'):</th>
                                <td></td>
                                <td><span class="display_currency pull-right" data-currency_symbol="true">{{ $total }}</span></td>
                            </tr>
                            <tr>
                                <th>@lang('sale.total_paid'):</th>
                                <td><b>(-)</b></td>
                                <td><span class="display_currency pull-right" data-currency_symbol="true">{{ $total_paid }}</span></td>
                            </tr>
                            <tr>
                                <th>@lang('lang_v1.sell_due'):</th>
                                <td></td>
                                <td><span class="display_currency pull-right" data-currency_symbol="true">{{ $total_due }}</span></td>
                            </tr>
                        </table>
                    </div>
                </div>
            </div>

            @if(!empty($payment_methods))
                <br>
                <div class="row">
                    <div class="col-xs-12">
                        <strong>@lang('lang_v1.payment_methods'):</strong><br>
                        <table class="table table-bordered">
                            <thead>
                                <tr class="bg-green">
                                    <th>@lang('lang_v1.method')</th>
                                    <th>@lang('sale.amount')</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($payment_methods as $method => $amount)
                                    <tr>
                                        <td>{{ $payment_types[$method] ?? $method }}</td>
                                        <td><span class="display_currency" data-currency_symbol="true">{{ $amount }}</span></td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            @endif

            <div class="row">
                <div class="col-md-12">
                    <strong>{{ __('lang_v1.activities') }}:</strong><br>
                    @includeIf('activity_log.activities', ['activity_type' => 'sell'])
                </div>
            </div>
        </div>
        <div class="modal-footer">
            <a href="#" class="print-invoice tw-dw-btn tw-dw-btn-primary tw-text-white no-print" data-href="{{ action([\App\Http\Controllers\GroupedInvoiceController::class, 'print'], [$groupedInvoice->id]) }}">
                <i class="fa fa-print" aria-hidden="true"></i> @lang('messages.print')
            </a>
            <button type="button" class="tw-dw-btn tw-dw-btn-neutral tw-text-white no-print" data-dismiss="modal">@lang('messages.close')</button>
        </div>
    </div>
</div>

<script type="text/javascript">
    $(document).ready(function(){
        var element = $('div.modal-xl');
        __currency_convert_recursively(element);
    });
</script>