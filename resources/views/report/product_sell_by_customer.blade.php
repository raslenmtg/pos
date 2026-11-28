@extends('layouts.app')
@section('title', __('lang_v1.product_quantity_sold_report'))

@section('content')
    <section class="content-header">
        <h1 class="tw-text-xl md:tw-text-3xl tw-font-bold tw-text-black">Quantités vendues par client</h1>
    </section>

    <section class="content">
        <div class="row">
            <div class="col-md-12">
                @component('components.filters', ['title' => __('report.filters'),'closed' => false])
                    <div class="col-md-6">
                        <div class="form-group">
                            {!! Form::label('psc_products', __('sale.product') . ':') !!}
                            {!! Form::select('psc_products[]', $products, null, ['class' => 'form-control select2', 'multiple', 'id' => 'psc_products', 'style' => 'width:100%']) !!}
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="form-group">
                            {!! Form::label('psc_customers', __('contact.customer') . ':') !!}
                            {!! Form::select('psc_customers[]', $customers, null, ['class' => 'form-control select2', 'multiple', 'id' => 'psc_customers', 'style' => 'width:100%']) !!}
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="form-group">
                            {!! Form::label('psc_location_id', __('purchase.business_location') . ':') !!}
                            {!! Form::select('psc_location_id', $business_locations, null, ['class' => 'form-control select2', 'style' => 'width:100%']) !!}
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="form-group">
                            {!! Form::label('psc_date_filter', __('report.date_range') . ':') !!}
                            {!! Form::text('psc_date_filter', null, ['placeholder' => __('lang_v1.select_a_date_range'), 'class' => 'form-control', 'id' => 'psc_date_filter', 'readonly']) !!}
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="form-group">
                            <label>&nbsp;</label><br>
                            <button type="button" class="btn btn-primary tw-w-full" id="psc_submit">
                                <i class="fa fa-search"></i> Afficher
                            </button>
                        </div>
                    </div>
                @endcomponent
            </div>
        </div>

        <div class="row">
            <div class="col-md-12">
                @component('components.widget', ['class' => 'box-primary'])
                    <p id="psc_hint" class="text-muted text-center" style="padding:20px;">
                        Sélectionnez un ou plusieurs produits, puis cliquez sur « Afficher ».
                    </p>
                    <div id="psc_wrap" class="table-responsive" style="display:none;">
                        <table class="table table-bordered table-striped" id="psc_table" style="width:100%"></table>
                    </div>
                @endcomponent
            </div>
        </div>
    </section>
@endsection

@section('javascript')
    <script>
        $(document).ready(function () {
            var psc_table = null;
            var applied = {};   // filters as they were when the button was clicked

            // Multi-selects stay open while you pick several items
            $('#psc_products, #psc_customers').each(function () {
                if ($(this).hasClass('select2-hidden-accessible')) {
                    $(this).select2('destroy');
                }
                $(this).select2({ closeOnSelect: false, width: '100%' });
            });

            // Date range: only sets the value, no reload
            $('#psc_date_filter').daterangepicker(dateRangeSettings, function (start, end) {
                $('#psc_date_filter').val(start.format(moment_date_format) + ' ~ ' + end.format(moment_date_format));
            });
            $('#psc_date_filter').on('cancel.daterangepicker', function () {
                $(this).val('');
            });
            var picker = $('#psc_date_filter').data('daterangepicker');
            $('#psc_date_filter').val(picker.startDate.format(moment_date_format) + ' ~ ' + picker.endDate.format(moment_date_format));

            var esc = function (t) { return $('<div>').text(t).html(); };

            // "Tous" on products: select every product
            $('#psc_products').on('select2:select', function (e) {
                if (e.params.data.id === '__all__') {
                    var all = $(this).find('option').map(function () { return this.value; }).get()
                        .filter(function (v) { return v && v !== '__all__'; });
                    $(this).val(all).trigger('change');
                }
            });

            // "Tous" on customers: clear specific selections so backend returns all customers
            $('#psc_customers').on('select2:select', function (e) {
                var vals = $(this).val() || [];
                if (e.params.data.id === '__all__') {
                    $(this).val([]).trigger('change');
                } else if (vals.indexOf('__all__') !== -1) {
                    $(this).val(vals.filter(function (v) { return v !== '__all__'; })).trigger('change');
                }
            });

            // Build the table from the filters, only when the button is clicked
            function psc_apply() {
                var selected = ($('#psc_products').select2('data') || []).filter(function (s) { return s.id !== '__all__'; });
                var ids = selected.map(function (s) { return s.id; });

                if (psc_table) {
                    psc_table.destroy();
                    psc_table = null;
                }
                $('#psc_table').empty();

                if (!ids.length) {
                    toastr.warning('Sélectionnez au moins un produit.');
                    $('#psc_wrap').hide();
                    $('#psc_hint').show();
                    return;
                }

                var p = $('#psc_date_filter').data('daterangepicker');
                applied = {
                    ids: ids,
                    customers: ($('#psc_customers').val() || [])
                        .filter(function (v) { return v && v !== '__all__'; })
                        .map(function (v) { return parseInt(v, 10); })
                        .filter(function (n) { return !isNaN(n) && n > 0; }),
                    location: $('#psc_location_id').val(),
                    start: $('#psc_date_filter').val() ? p.startDate.format('YYYY-MM-DD') : null,
                    end: $('#psc_date_filter').val() ? p.endDate.format('YYYY-MM-DD') : null
                };

                $('#psc_hint').hide();
                $('#psc_wrap').show();

                var thead = '<thead><tr><th>Client</th>';
                var foot = '<tfoot><tr class="bg-gray font-17 footer-total text-right"><td class="text-left"><strong>Total :</strong></td>';
                var columns = [{ data: 'customer', name: 'c.name' }];

                selected.forEach(function (s) {
                    thead += '<th class="text-right">' + esc(s.text) + '</th>';
                    foot += '<td id="psc_foot_v_' + s.id + '"></td>';
                    columns.push({ data: 'v_' + s.id, name: 'v_' + s.id, searchable: false, className: 'text-right' });
                });
                thead += '<th class="text-right">Total</th></tr></thead>';
                foot += '<td id="psc_foot_row_total"></td></tr></tfoot>';
                columns.push({ data: 'row_total', name: 'row_total', searchable: false, className: 'text-right' });

                $('#psc_table').html(thead + foot);

                psc_table = $('#psc_table').DataTable({
                    processing: true,
                    serverSide: true,
                    autoWidth: false,
                    searching: false,
                    order: [[ids.length + 1, 'desc']],
                    ajax: {
                        url: '/reports/product-sell-by-customer',
                        data: function (d) {
                            // uses the applied filters, so paging doesn't pick up unsubmitted changes
                            d.product_ids = applied.ids;
                            d.customer_ids = applied.customers;
                            d.location_id = applied.location;
                            d.start_date = applied.start;
                            d.end_date = applied.end;
                        }
                    },
                    columns: columns,
                    drawCallback: function () {
                        var json = this.api().ajax.json() || {};
                        var t = json.totals || {};
                        ids.forEach(function (id) { $('#psc_foot_v_' + id).text(t['v_' + id] || ''); });
                        $('#psc_foot_row_total').text(t.row_total || '');
                    }
                });
            }

            $('#psc_submit').on('click', psc_apply);
        });
    </script>
@endsection