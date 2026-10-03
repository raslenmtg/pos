@extends('layouts.app')
@section('title', 'Rapport des remises')

@section('content')
    <section class="content-header">
        <h1 class="tw-text-xl md:tw-text-3xl tw-font-bold tw-text-black">Rapport des remises</h1>
    </section>

    <section class="content no-print">
        <div class="row">
            <div class="col-md-12">
                @component('components.filters', ['title' => __('report.filters')])
                    {!! Form::open(['url' => '#', 'method' => 'get', 'id' => 'discount_report_form']) !!}
                    <div class="col-md-3">
                        <div class="form-group">
                            {!! Form::label('customer_id', __('contact.customer') . ':') !!}
                            <div class="input-group">
                                <span class="input-group-addon"><i class="fa fa-user"></i></span>
                                {!! Form::select('customer_id', $customers, null, ['class' => 'form-control select2', 'style' => 'width:100%', 'placeholder' => __('messages.all')]) !!}
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="form-group">
                            {!! Form::label('location_id', __('purchase.business_location') . ':') !!}
                            <div class="input-group">
                                <span class="input-group-addon"><i class="fa fa-map-marker"></i></span>
                                {!! Form::select('location_id', $business_locations, null, ['class' => 'form-control select2', 'style' => 'width:100%', 'placeholder' => __('messages.all')]) !!}
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="form-group">
                            {!! Form::label('discount_kind', 'Type de remise :') !!}
                            <div class="input-group">
                                <span class="input-group-addon"><i class="fa fa-percent"></i></span>
                                {!! Form::select('discount_kind', ['' => 'Toutes', 'line' => 'Remise par ligne', 'global' => 'Remise globale'], null, ['class' => 'form-control select2', 'style' => 'width:100%']) !!}
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="form-group">
                            {!! Form::label('product_ids', 'Produits :') !!}
                            <div class="input-group">
                                <span class="input-group-addon"><i class="fa fa-cubes"></i></span>
                                {!! Form::select('product_ids[]', $products, null, ['class' => 'form-control select2', 'id' => 'product_ids', 'multiple' => 'multiple', 'style' => 'width:100%']) !!}
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="form-group">
                            {!! Form::label('dr_date_filter', __('report.date_range') . ':') !!}
                            {!! Form::text('date_range', null, ['placeholder' => __('lang_v1.select_a_date_range'), 'class' => 'form-control', 'id' => 'dr_date_filter', 'readonly']) !!}
                        </div>
                    </div>
                    {!! Form::close() !!}
                @endcomponent
            </div>
        </div>

        <div class="row">
            <div class="col-md-12">
                @component('components.widget', ['class' => 'box-primary'])
                    <div class="table-responsive">
                        <table class="table table-bordered table-striped" id="discount_report_table">
                            <thead>
                            <tr>
                                <th>Date</th>
                                <th>@lang('sale.invoice_no')</th>
                                <th>@lang('contact.customer')</th>
                                <th>@lang('purchase.business_location')</th>
                                <th>Total brut</th>
                                <th>Remise lignes</th>
                                <th>Remise produit(s)</th>
                                <th>Remise globale</th>
                                <th>Total remise</th>
                                <th>Total final</th>
                                <th>@lang('messages.action')</th>
                            </tr>
                            </thead>
                            <tfoot>
                            <tr class="bg-gray font-17 footer-total text-center">
                                <td colspan="4"><strong>@lang('sale.total'):</strong></td>
                                <td><span class="display_currency" id="footer_gross" data-currency_symbol="true"></span></td>
                                <td><span class="display_currency" id="footer_line" data-currency_symbol="true"></span></td>
                                <td><span class="display_currency" id="footer_product" data-currency_symbol="true"></span></td>
                                <td><span class="display_currency" id="footer_global" data-currency_symbol="true"></span></td>
                                <td><span class="display_currency" id="footer_discount" data-currency_symbol="true"></span></td>
                                <td><span class="display_currency" id="footer_final" data-currency_symbol="true"></span></td>
                                <td></td>
                            </tr>
                            </tfoot>
                        </table>
                    </div>
                @endcomponent
            </div>
        </div>
    </section>

    <div class="modal fade view_modal" tabindex="-1" role="dialog" aria-labelledby="gridSystemModalLabel"></div>
@endsection

@section('javascript')
    <script>
        $(document).ready(function () {
            $('#dr_date_filter').daterangepicker(dateRangeSettings, function (start, end) {
                $('#dr_date_filter').val(start.format(moment_date_format) + ' ~ ' + end.format(moment_date_format));
                discount_table.ajax.reload();
            });
            $('#dr_date_filter').on('cancel.daterangepicker', function () {
                $(this).val('');
                discount_table.ajax.reload();
            });

            var discount_table = $('#discount_report_table').DataTable({
                processing: true,
                serverSide: true,
                aaSorting: [[0, 'desc']],
                ajax: {
                    url: "{{ route('reports.discount_report') }}",
                    data: function (d) {
                        var start = '', end = '';
                        if ($('#dr_date_filter').val()) {
                            start = $('#dr_date_filter').data('daterangepicker').startDate.format('YYYY-MM-DD');
                            end = $('#dr_date_filter').data('daterangepicker').endDate.format('YYYY-MM-DD');
                        }
                        d.start_date = start;
                        d.end_date = end;
                        d.customer_id = $('#customer_id').val();
                        d.location_id = $('#location_id').val();
                        d.discount_kind = $('#discount_kind').val();
                        d.product_ids = $('#product_ids').val();
                    }
                },
                columns: [
                    { data: 'transaction_date', name: 't.transaction_date' },
                    { data: 'invoice_no', name: 't.invoice_no' },
                    { data: 'customer', name: 'customer' },
                    { data: 'location_name', name: 'bl.name' },
                    { data: 'gross_total', name: 'gross_total', searchable: false },
                    { data: 'line_discount', name: 'line_discount', searchable: false },
                    { data: 'product_discount', name: 'product_discount', searchable: false, visible: false },
                    { data: 'global_discount', name: 'global_discount', searchable: false },
                    { data: 'total_discount', name: 'total_discount', searchable: false },
                    { data: 'final_total', name: 't.final_total', searchable: false },
                    { data: 'action', orderable: false, searchable: false }
                ],
                fnDrawCallback: function () {
                    var sum = function (sel) {
                        var t = 0;
                        $('#discount_report_table ' + sel).each(function () {
                            t += parseFloat($(this).data('orig-value')) || 0;
                        });
                        return t;
                    };
                    $('#footer_gross').text(sum('.gross-total'));
                    $('#footer_line').text(sum('.line-discount'));
                    $('#footer_product').text(sum('.product-discount'));
                    $('#footer_global').text(sum('.global-discount'));
                    $('#footer_discount').text(sum('.total-discount'));
                    $('#footer_final').text(sum('.final-total'));
                    __currency_convert_recursively($('#discount_report_table'));
                }
            });

            $('#customer_id, #location_id, #discount_kind, #product_ids').on('change', function () {
                // la colonne "Remise produit(s)" (index 6) n'est visible que si un produit est filtré
                var hasProduct = ($('#product_ids').val() || []).length > 0;
                discount_table.column(6).visible(hasProduct);
                discount_table.ajax.reload();
            });
        });
    </script>
@endsection