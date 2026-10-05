@php
    $uid = strtolower($layout->type); // 'bl' / 'br': keeps ids unique when both forms are on the same page
    $custom_labels = json_decode(session('business.custom_labels'), true);

    // checkbox cell helper: $cb(field name, label, checked)
    $cb = function ($name, $label, $checked, $extra_class = '') {
        return '<div class="col-sm-3 '.$extra_class.'"><div class="form-group"><div class="checkbox"><label>'
            .Form::checkbox($name, 1, (bool) $checked, ['class' => 'input-icheck'])
            .' '.$label.'</label></div></div></div>';
    };

    // custom field checkbox cell: $cf(list, value, label, selected list)
    $cf = function ($list, $value, $label) use ($layout) {
        $selected = (array) $layout->setting($list, []);
        return '<div class="col-sm-3"><div class="form-group"><div class="checkbox"><label>'
            .Form::checkbox('common_settings['.$list.'][]', $value, in_array($value, $selected), ['class' => 'input-icheck'])
            .' '.$label.'</label></div></div></div>';
    };
@endphp

{!! Form::open(['url' => route('delivery-layouts.save'), 'method' => 'post', 'files' => true, 'class' => 'delivery-layout-form']) !!}
{!! Form::hidden('type', $layout->type) !!}

{{-- ===================== HEADER ===================== --}}
<div class="box box-solid">
    <div class="box-body">
        <div class="row">
            <div class="col-sm-12 hide-for-letterhead">
                <div class="form-group">
                    {!! Form::label($uid.'_header_text', __('invoice.header_text') . ':') !!}
                    {!! Form::textarea('header_text', $layout->header_text, ['class' => 'form-control', 'id' => $uid.'_header_text',
                      'placeholder' => __('invoice.header_text'), 'rows' => 3]) !!}
                </div>
            </div>
        </div>

        <div class="row hide-for-letterhead">
            @for($i = 1; $i <= 5; $i++)
                <div class="col-sm-3">
                    <div class="form-group">
                        {!! Form::label($uid.'_sub_heading_line'.$i, __('lang_v1.sub_heading_line', ['_number_' => $i]) . ':') !!}
                        {!! Form::text('sub_heading_line'.$i, $layout->{'sub_heading_line'.$i}, ['class' => 'form-control', 'id' => $uid.'_sub_heading_line'.$i,
                          'placeholder' => __('lang_v1.sub_heading_line', ['_number_' => $i])]) !!}
                    </div>
                </div>
            @endfor
        </div>
        {!! $cb('show_logo', __('invoice.show_logo'), $layout->show_logo) !!}
    </div>
</div>

{{-- ===================== BUSINESS / CUSTOMER ===================== --}}
<div class="box box-solid">
    <div class="box-body">
        <div class="row">
            {!! $cb('show_business_name', __('invoice.show_business_name'), $layout->show_business_name) !!}
            {!! $cb('show_location_name', __('invoice.show_location_name'), $layout->show_location_name) !!}
            {!! $cb('show_sales_person', __('lang_v1.show_sales_person'), $layout->show_sales_person) !!}
            {!! $cb('show_commission_agent', __('lang_v1.show_commission_agent'), $layout->show_commission_agent) !!}
            {!! $cb('show_time', 'Afficher l\'heure avec la date', $layout->show_time) !!}

            <div class="clearfix"></div>
            <div class="col-sm-12"><h4>@lang('lang_v1.fields_for_customer_details'):</h4></div>
            {!! $cb('show_customer', __('invoice.show_customer'), $layout->show_customer) !!}
            {!! $cb('common_settings[show_client_id]', __('lang_v1.show_client_id'), $layout->setting('show_client_id')) !!}
            {!! $cb('common_settings[show_customer_tax_number]', 'Matricule fiscal du client', $layout->setting('show_customer_tax_number')) !!}
            {!! $cb('common_settings[show_shipping_address]', __('lang_v1.shipping_address'), $layout->setting('show_shipping_address')) !!}
            {!! $cb('show_reward_point', __('lang_v1.show_reward_point'), $layout->show_reward_point) !!}
            <div class="clearfix"></div>
            @foreach([1, 2, 3, 4] as $n)
                {!! $cf('contact_custom_fields', 'custom_field'.$n, $custom_labels['contact']['custom_field_'.$n] ?? __('lang_v1.contact_custom_field'.$n)) !!}
            @endforeach
        </div>

        <div class="row hide-for-letterhead">
            <div class="col-sm-12"><h4>@lang('invoice.fields_to_be_shown_in_address'):</h4></div>
            {!! $cb('show_landmark', __('business.landmark'), $layout->show_landmark) !!}
            {!! $cb('show_city', __('business.city'), $layout->show_city) !!}
            {!! $cb('show_state', __('business.state'), $layout->show_state) !!}
            <div class="clearfix"></div>
            {!! $cb('show_zip_code', __('business.zip_code'), $layout->show_zip_code) !!}
            @foreach([1, 2, 3, 4] as $n)
                {!! $cf('location_custom_fields', 'custom_field'.$n, $custom_labels['location']['custom_field_'.$n] ?? __('lang_v1.location_custom_field'.$n)) !!}
            @endforeach

            <div class="clearfix"></div>
            <div class="col-sm-12"><h4>@lang('invoice.fields_to_shown_for_communication'):</h4></div>
            {!! $cb('show_mobile_number', __('invoice.show_mobile_number'), $layout->show_mobile_number) !!}
            {!! $cb('show_alternate_number', __('invoice.show_alternate_number'), $layout->show_alternate_number) !!}
            {!! $cb('show_email', __('invoice.show_email'), $layout->show_email) !!}

            <div class="col-sm-12"><h4>@lang('invoice.fields_to_shown_for_tax'):</h4></div>
            {!! $cb('show_tax_1', __('invoice.show_tax_1'), $layout->show_tax_1) !!}
        </div>
    </div>
</div>

{{-- ===================== PRODUCT LINES ===================== --}}
<div class="box box-solid">
    <div class="box-body">
        <div class="row">
            <div class="col-sm-12"><h4>@lang('lang_v1.product_details_to_be_shown'):</h4></div>
            {!! $cb('show_sku', __('lang_v1.show_sku'), $layout->show_sku) !!}
            {!! $cb('show_brand', __('lang_v1.show_brand'), $layout->show_brand) !!}
            {!! $cb('show_cat_code', 'Afficher le code catégorie', $layout->show_cat_code) !!}
            {!! $cb('show_image', 'Afficher l\'image du produit', $layout->show_image) !!}
            <div class="clearfix"></div>
            {!! $cb('show_sale_description', __('lang_v1.show_sale_description'), $layout->show_sale_description) !!}
            {!! $cb('common_settings[show_product_description]', __('lang_v1.show_product_description'), $layout->setting('show_product_description')) !!}
            <div class="clearfix"></div>
            @foreach([1, 2, 3, 4] as $n)
                {!! $cf('product_custom_fields', 'product_custom_field'.$n, $custom_labels['product']['custom_field_'.$n] ?? __('lang_v1.product_custom_field'.$n)) !!}
            @endforeach
            <div class="clearfix"></div>
            @if(request()->session()->get('business.enable_product_expiry') == 1)
                {!! $cb('show_expiry', __('lang_v1.show_product_expiry'), $layout->show_expiry) !!}
            @endif
            @if(request()->session()->get('business.enable_lot_number') == 1)
                {!! $cb('show_lot', __('lang_v1.show_lot_number'), $layout->show_lot) !!}
            @endif
        </div>
    </div>
</div>

{{-- ===================== PRICES, BALANCE, PAYMENTS ===================== --}}
<div class="box box-solid">
    <div class="box-body">
        <div class="row">
            <div class="col-sm-12"><h4>Prix et solde :</h4></div>
            {!! $cb('show_prices', 'Afficher les prix (P.U, sous-total, total)', $layout->show_prices) !!}
            {!! $cb('common_settings[show_discount]', 'Afficher les remises', $layout->setting('show_discount'), 'price-dependent') !!}
            {!! $cb('common_settings[show_total_in_words]', __('lang_v1.show_total_in_words'), $layout->setting('show_total_in_words'), 'price-dependent') !!}
            {!! $cb('show_payments', __('invoice.show_payments'), $layout->show_payments, 'price-dependent') !!}
            {!! $cb('show_total_payed', __('invoice.show_total_payed'), $layout->show_total_payed, 'price-dependent') !!}
            {!! $cb('show_total_due', __('invoice.show_total_due'), $layout->show_total_due, 'price-dependent') !!}
            <div class="clearfix"></div>
            {!! $cb('show_previous_bal', 'Afficher le solde dû', $layout->show_previous_bal) !!}
        </div>
    </div>
</div>

{{-- ===================== FOOTER ===================== --}}
<div class="box box-solid">
    <div class="box-body">
        <div class="row">
            {!! $cb('common_settings[show_received_by]', 'Afficher « Reçu le : »', $layout->setting('show_received_by')) !!}
            {!! $cb('common_settings[show_signature]', __('lang_v1.authorized_signatory'), $layout->setting('show_signature')) !!}
            <div class="clearfix"></div>
            <div class="col-sm-12">
                <div class="form-group">
                    {!! Form::label($uid.'_footer_text', __('invoice.footer_text') . ':') !!}
                    {!! Form::textarea('footer_text', $layout->footer_text, ['class' => 'form-control', 'id' => $uid.'_footer_text',
                      'placeholder' => __('invoice.footer_text'), 'rows' => 3]) !!}
                </div>
            </div>
        </div>
    </div>
</div>

<div class="row">
    <div class="col-sm-12 text-center">
        <button type="submit" class="tw-dw-btn tw-dw-btn-primary tw-text-white tw-dw-btn-lg">@lang('messages.save')</button>
    </div>
</div>
{!! Form::close() !!}

