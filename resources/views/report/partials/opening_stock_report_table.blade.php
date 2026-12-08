<table class="table table-striped">
    <tr>
        <th>{{ __('home.total_purchase') }}:<br><small class="text-muted">(@lang('product.exc_of_tax'), @lang('sale.discount'))</small></th>
        <td>
            <span class="display_currency" data-currency_symbol="true">{{$data['total_purchase']}}</span>
        </td>
    </tr>
    <tr>
        <th>{{ __('report.total_stock_adjustment') }}:</th>
        <td>
            <span class="display_currency" data-currency_symbol="true">{{$data['total_adjustment']}}</span>
        </td>
    </tr>
    <tr>
        <th>{{ __('report.inventory_reconciliation') }}:</th>
        <td>
            <span class="display_currency" data-currency_symbol="true">{{$data['total_inventory_adjustment']}}</span>
        </td>
    </tr> 
    <tr>
        <th>{{ __('report.total_expense') }}:</th>
        <td>
            <span class="display_currency" data-currency_symbol="true">{{$data['total_expense']}}</span>
        </td>
    </tr>
    <tr>
        <th>{{ __('lang_v1.total_purchase_shipping_charge') }}:</th>
        <td>
            <span class="display_currency" data-currency_symbol="true">{{$data['total_purchase_shipping_charge']}}</span>
        </td>
    </tr>
    <tr>
        <th>{{ __('lang_v1.purchase_additional_expense') }}:</th>
        <td>
            <span class="display_currency" data-currency_symbol="true">{{$data['total_purchase_additional_expense']}}</span>
        </td>
    </tr>
    <tr>
        <th>{{ __('lang_v1.total_transfer_shipping_charge') }}:</th>
        <td>
            <span class="display_currency" data-currency_symbol="true">{{$data['total_transfer_shipping_charges']}}</span>
        </td>
    </tr>
    <tr>
        <th>{{ __('lang_v1.total_purchase_return') }}:</th>
        <td>
            <span class="display_currency" data-currency_symbol="true">{{$data['total_purchase_return']}}</span>
        </td>
    </tr>
    <tr>
        <th>{{ __('lang_v1.total_purchase_discount') }}:</th>
        <td>
            <span class="display_currency" data-currency_symbol="true">{{$data['total_purchase_discount']}}</span>
        </td>
    </tr>

    @foreach($data['left_side_module_data'] as $module_data)
        <tr>
            <th>{{ $module_data['label'] }}:</th>
            <td>
                <span class="display_currency" data-currency_symbol="true">{{ $module_data['value'] }}</span>
            </td>
        </tr>
    @endforeach
</table>