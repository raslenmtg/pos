@extends('layouts.app')
@section('title', __('messages.edit') . ' - ' . $stock_adjustment->ref_no)

@section('content')

    <!-- Content Header (Page header) -->
    <section class="content-header">
        <br>
        <h1 class="tw-text-xl md:tw-text-3xl tw-font-bold tw-text-black">@lang('messages.edit') — {{ $stock_adjustment->ref_no }}</h1>
        <small style="color: gray;">L'ancien ajustement est annulé puis remplacé par les nouvelles lignes (stock recalculé).</small>
    </section>

    <!-- Main content -->
    <section class="content no-print">
        {!! Form::open([
            'url' => action([\App\Http\Controllers\StockAdjustmentController::class, 'update'], [$stock_adjustment->id]),
            'method' => 'put',
            'id' => 'stock_adjustment_form',
        ]) !!}

        @component('components.widget', ['class' => 'box-solid'])
            <div class="row">
                <div class="col-sm-3">
                    <div class="form-group">
                        {!! Form::label('location_id', __('purchase.business_location') . ':*') !!}
                        {!! Form::select('location_id_display', $business_locations, $stock_adjustment->location_id, [
                            'class' => 'form-control select2',
                            'id' => 'location_id',
                            'disabled',
                        ]) !!}
                        {!! Form::hidden('location_id', $stock_adjustment->location_id, ['id' => 'location_id_hidden']) !!}
                    </div>
                </div>
                <div class="col-sm-3">
                    <div class="form-group">
                        {!! Form::label('ref_no', __('purchase.ref_no') . ':') !!}
                        {!! Form::text('ref_no', $stock_adjustment->ref_no, ['class' => 'form-control']) !!}
                    </div>
                </div>
                <div class="col-sm-3">
                    <div class="form-group">
                        {!! Form::label('transaction_date', __('messages.date') . ':*') !!}
                        <div class="input-group">
                            <span class="input-group-addon">
                                <i class="fa fa-calendar"></i>
                            </span>
                            {!! Form::text('transaction_date', @format_datetime($stock_adjustment->transaction_date), ['class' => 'form-control', 'readonly', 'required']) !!}
                        </div>
                    </div>
                </div>
                <div class="col-sm-3">
                    <div class="form-group">
                        {!! Form::label('adjustment_type', __('stock_adjustment.adjustment_type') . ':*') !!} @show_tooltip(__('tooltip.adjustment_type'))
                        {!! Form::select(
                            'adjustment_type',
                            [ 'theft' => 'Vol',
        'expired' => 'Produit expiré',
        'damaged' => 'Produit endommagé / cassé',
        'transport_damage' => 'Dommage lors du transport',
        'unknown' => 'Perte inconnue',
        'other' => 'Autre'],
                            $stock_adjustment->adjustment_type,
                            ['class' => 'form-control select2', 'placeholder' => __('messages.please_select'), 'required'],
                        ) !!}
                    </div>
                </div>
            </div>
        @endcomponent

        @component('components.widget', ['class' => 'box-solid'])
            <div class="row">
                <div class="col-sm-8 col-sm-offset-2">
                    <div class="form-group">
                        <div class="input-group">
                            <span class="input-group-addon">
                                <i class="fa fa-search"></i>
                            </span>
                            {!! Form::text('search_product', null, [
                                'class' => 'form-control',
                                'id' => 'search_product_for_srock_adjustment',
                                'placeholder' => __('stock_adjustment.search_product'),
                                
                            ]) !!}
                        </div>
                    </div>
                </div>
            </div>
            <div class="row">
                <div class="col-sm-10 col-sm-offset-1">
                    <input type="hidden" id="product_row_index" value="0">
                    <input type="hidden" id="total_amount" name="final_total" value="{{ $stock_adjustment->final_total }}">
                    <div class="table-responsive">
                        <table class="table table-bordered table-striped table-condensed" id="stock_adjustment_product_table">
                            <thead>
                            <tr>
                                <th class="col-sm-4 text-center">
                                    @lang('sale.product')
                                </th>
                                <th class="col-sm-2 text-center">
                                    @lang('sale.qty')
                                </th>
                                <th class="col-sm-2 text-center show_price_with_permission">
                                    @lang('sale.unit_price')
                                </th>
                                <th class="col-sm-2 text-center show_price_with_permission">
                                    @lang('sale.subtotal')
                                </th>
                                <th class="col-sm-2 text-center"><i class="fa fa-trash" aria-hidden="true"></i></th>
                            </tr>
                            </thead>
                            <tbody>
                            </tbody>
                            <tfoot>
                            <tr class="text-center show_price_with_permission">
                                <td colspan="3"></td>
                                <td>
                                    <div class="pull-right"><b>@lang('stock_adjustment.total_amount'):</b> <span
                                                id="total_adjustment">0.00</span></div>
                                </td>
                            </tr>
                            </tfoot>
                        </table>
                    </div>
                </div>
            </div>
        @endcomponent

        @component('components.widget', ['class' => 'box-solid'])
            <div class="row">
                <div class="col-sm-4">
                    <div class="form-group">
                        {!! Form::label('total_amount_recovered', __('stock_adjustment.total_amount_recovered') . ':') !!} @show_tooltip(__('tooltip.total_amount_recovered'))
                        {!! Form::text('total_amount_recovered', @num_format($stock_adjustment->total_amount_recovered), [
                            'class' => 'form-control input_number',
                            'placeholder' => __('stock_adjustment.total_amount_recovered'),
                        ]) !!}
                    </div>
                </div>
                <div class="col-sm-4">
                    <div class="form-group">
                        {!! Form::label('additional_notes', __('stock_adjustment.reason_for_stock_adjustment') . ':') !!}
                        {!! Form::textarea('additional_notes', $stock_adjustment->additional_notes, [
                            'class' => 'form-control',
                            'placeholder' => __('stock_adjustment.reason_for_stock_adjustment'),
                            'rows' => 3,
                        ]) !!}
                    </div>
                </div>
            </div>
            <div class="row">
                <div class="col-sm-12 text-center">
                    <button type="submit" class="tw-dw-btn tw-dw-btn-primary tw-dw-btn-lg tw-text-white">@lang('messages.update')</button>
                    <a href="{{ action([\App\Http\Controllers\StockAdjustmentController::class, 'index']) }}" class="tw-dw-btn tw-dw-btn-neutral tw-dw-btn-lg tw-text-white">@lang('messages.cancel')</a>
                </div>
            </div>
        @endcomponent
        {!! Form::close() !!}
    </section>
@stop
@section('javascript')
    <script src="{{ asset('js/stock_adjustment.js?v=' . $asset_v) }}"></script>
    <script type="text/javascript">
        __page_leave_confirmation('#stock_adjustment_form');

        // Recharge les lignes existantes dans le tableau (une par une pour garder row_index correct)
        var existing_lines = @json($lines);
        $(function () {
            $('#search_product_for_srock_adjustment').removeAttr('disabled');
            var i = 0;
            (function next() {
                if (i >= existing_lines.length) {
                    if (typeof update_table_total === 'function') { update_table_total(); }
                    return;
                }
                var l = existing_lines[i++];
                var row_index = parseInt($('#product_row_index').val());
                $.ajax({
                    method: 'POST',
                    url: '/stock-adjustments/get_product_row',
                    data: {
                        row_index: row_index,
                        variation_id: l.variation_id,
                        location_id: $('#location_id').val(),
                        transaction_id: {{ (int) $stock_adjustment->id }},
                        is_edit: 1
                    },
                    dataType: 'html',
                    success: function (html) {
                        $('table#stock_adjustment_product_table tbody').append(html);
                        $('#product_row_index').val(row_index + 1);
                        var tr = $('table#stock_adjustment_product_table tbody tr').last();
                        var q = tr.find('input.product_quantity');

                        // Le stock disponible actuel ne contient plus l'ancienne quantité : on la rajoute au maximum autorisé
                        var base = parseFloat(q.data('qty_available')) || 0;
                        var lot = tr.find('select.lot_number');
                        if (lot.length && l.lot_no_line_id) {
                            lot.val(l.lot_no_line_id);
                            base = parseFloat(lot.find(':selected').data('qty_available')) || base;
                        }
                        q.attr('data-rule-max-value', base + l.quantity);
                        q.removeAttr('data-msg-max-value');

                        // Garder le prix unitaire de l'ajustement d'origine (et non le prix actuel du produit)
                        __write_number(tr.find('input.product_unit_price'), l.unit_price);
                        __write_number(q, l.quantity);
                        q.trigger('change');
                        next();
                    },
                    error: function () { toastr.error('Erreur de chargement des lignes'); },
                });
            })();
        });
    </script>
@endsection


@cannot('view_purchase_price')
    <style>
        .show_price_with_permission {
            display: none !important;
        }
    </style>
@endcannot