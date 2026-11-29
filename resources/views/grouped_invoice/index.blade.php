@extends('layouts.app')

@section('title', __('lang_v1.grouped_invoice'))

@section('content')
    <section class="content-header">
        <h1 class="tw-text-xl md:tw-text-3xl tw-font-bold tw-text-black">@lang('lang_v1.grouped_invoice')</h1>
    </section>

    <section class="content no-print">

        @component('components.filters', ['title' => __('report.filters')])
            <div class="col-md-3">
                <div class="form-group">
                    {!! Form::label('gi_filter_customer', __('sale.customer_name') . ':') !!}
                    <div class="input-group">
                        <span class="input-group-addon"><i class="fa fa-user"></i></span>
                        {!! Form::select('gi_filter_customer', $customers, null, ['class' => 'form-control select2', 'style' => 'width:100%', 'placeholder' => __('lang_v1.all'), 'id' => 'gi_filter_customer']); !!}
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="form-group">
                    {!! Form::label('gi_filter_location', __('sale.location') . ':') !!}
                    <div class="input-group">
                        <span class="input-group-addon"><i class="fa fa-map-marker"></i></span>
                        {!! Form::select('gi_filter_location', $business_locations, null, ['class' => 'form-control select2', 'style' => 'width:100%', 'placeholder' => __('lang_v1.all'), 'id' => 'gi_filter_location']); !!}
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="form-group">
                    {!! Form::label('gi_filter_status', __('sale.payment_status') . ':') !!}
                    {!! Form::select('gi_filter_status', ['paid' => __('lang_v1.paid'), 'partial' => __('lang_v1.partial'), 'due' => __('lang_v1.due')], null, ['class' => 'form-control select2', 'style' => 'width:100%', 'placeholder' => __('lang_v1.all'), 'id' => 'gi_filter_status']); !!}
                </div>
            </div>
            <div class="col-md-3">
                <div class="form-group">
                    {!! Form::label('gi_filter_date_range', __('report.date_range') . ':') !!}
                    <div class="input-group">
                        <span class="input-group-addon"><i class="fa fa-calendar"></i></span>
                        {!! Form::text('gi_filter_date_range', null, ['placeholder' => __('lang_v1.select_a_date_range'), 'class' => 'form-control', 'readonly', 'id' => 'gi_filter_date_range']); !!}
                    </div>
                </div>
            </div>
        @endcomponent

        @component('components.widget', ['class' => 'box-primary', 'title' => 'Factures groupées'])
            @can('sell.create')
                @slot('tool')
                    <div class="box-tools">
                        <a class="tw-dw-btn tw-bg-gradient-to-r tw-from-indigo-600 tw-to-blue-500 tw-font-bold tw-text-white tw-border-none tw-rounded-full pull-right"
                           href="{{ action([\App\Http\Controllers\GroupedInvoiceController::class, 'create']) }}">
                            <i class="fa fa-plus"></i> @lang('messages.add')
                        </a>
                    </div>
                @endslot
            @endcan

            <div class="table-responsive">
                <table class="table table-bordered table-striped ajax_view" id="gi_table" style="width:100%">
                    <thead>
                    <tr>
                        <th>@lang('messages.action')</th>
                        <th>@lang('messages.date')</th>
                        <th>@lang('invoice.invoice_no')</th>
                        <th>@lang('sale.customer_name')</th>
                        <th>@lang('sale.location')</th>
                        <th>@lang('sale.total_amount')</th>
                        <th>@lang('sale.total_paid')</th>
                        <th>@lang('lang_v1.sell_due')</th>
                        <th>@lang('sale.sale_count')</th>
                    </tr>
                    </thead>
                    <tfoot>
                    <tr class="bg-gray font-17 footer-total text-center">
                        <td colspan="5"><strong>@lang('sale.total'):</strong></td>
                        <td class="gi_footer_total"></td>
                        <td class="gi_footer_paid"></td>
                        <td class="gi_footer_due"></td>
                        <td></td>
                    </tr>
                    </tfoot>
                </table>
            </div>
        @endcomponent

    </section>
@endsection

@section('javascript')
    <script type="text/javascript">
        $(document).ready(function () {
            function orig(html) {
                var v = $('<div>').html(html || '').find('[data-orig-value]').first().data('orig-value');
                return parseFloat(v) || 0;
            }

            var gi_table = $('#gi_table').DataTable({
                processing: true,
                serverSide: true,
                aaSorting: [[1, 'desc']],
                scrollY: '75vh',
                scrollX: true,
                autoWidth: true,
                scrollCollapse: true,
                ajax: {
                    url: '{{ action([\App\Http\Controllers\GroupedInvoiceController::class, "index"]) }}',
                    data: function (d) {
                        d.customer_id = $('#gi_filter_customer').val();
                        d.location_id = $('#gi_filter_location').val();
                        d.payment_status = $('#gi_filter_status').val();
                        if ($('#gi_filter_date_range').val()) {
                            var picker = $('#gi_filter_date_range').data('daterangepicker');
                            d.start_date = picker.startDate.format('YYYY-MM-DD');
                            d.end_date = picker.endDate.format('YYYY-MM-DD');
                        }
                        d = __datatable_ajax_callback(d);
                    }
                },
                columns: [
                    { data: 'action', name: 'action', orderable: false, searchable: false },
                    { data: 'transaction_date', name: 'transactions.transaction_date',orderable: false, searchable: false },
                    { data: 'invoice_no', name: 'transactions.invoice_no' },
                    { data: 'contact_name', name: 'contacts.name' },
                    { data: 'location_name', name: 'bl.name',orderable: false, searchable: false },
                    { data: 'final_total', name: 'transactions.final_total', searchable: false },
                    { data: 'total_paid', name: 'total_paid', orderable: false, searchable: false },
                    { data: 'total_remaining', name: 'total_remaining', orderable: false, searchable: false },
                    { data: 'sales_invoices', name: 'sales_invoices', orderable: false, className: 'text-center' }
                ],
                fnDrawCallback: function () {
                    __currency_convert_recursively($('#gi_table'));
                },
                footerCallback: function (row, data) {
                    var t = 0, p = 0, r = 0;
                    for (var i in data) {
                        t += orig(data[i].final_total);
                        p += orig(data[i].total_paid);
                        r += orig(data[i].total_remaining);
                    }
                    $('.gi_footer_total').html(__currency_trans_from_en(t));
                    $('.gi_footer_paid').html(__currency_trans_from_en(p));
                    $('.gi_footer_due').html(__currency_trans_from_en(r));
                }
            });

            // Filters
            $('#gi_filter_date_range').daterangepicker(dateRangeSettings, function (start, end) {
                $('#gi_filter_date_range').val(start.format(moment_date_format) + ' ~ ' + end.format(moment_date_format));
                gi_table.ajax.reload();
            });
            $('#gi_filter_date_range').on('cancel.daterangepicker', function () {
                $(this).val('');
                gi_table.ajax.reload();
            });
            $('#gi_filter_customer, #gi_filter_location, #gi_filter_status').on('change', function () {
                gi_table.ajax.reload();
            });

            // Print with the business invoice layout (ContactController@printGlobalInvoice)
            $(document).on('click', 'a.print-grouped-invoice', function (e) {
                e.preventDefault();
                var link = $(this);
                $.ajax({
                    method: 'POST',
                    url: link.data('href'),
                    dataType: 'json',
                    data: {
                        _token: $('meta[name="csrf-token"]').attr('content'),
                        contact_id: link.data('contact-id'),
                        ids: String(link.data('ids')).split(',')
                    },
                    success: function (result) {
                        if (result.success === 1 && result.receipt && result.receipt.html_content !== '') {
                            $('#receipt_section').html(result.receipt.html_content);
                            __currency_convert_recursively($('#receipt_section'));
                            var old_title = document.title;
                            if (result.receipt.print_title) { document.title = result.receipt.print_title; }
                            __print_receipt('receipt_section');
                            setTimeout(function () { document.title = old_title; }, 3000);
                        } else {
                            toastr.error(result.msg || 'Impossible de générer la facture.');
                        }
                    },
                    error: function () {
                        toastr.error('Erreur lors de l\'impression.');
                    }
                });
            });

            // Delete (releases the grouped sales)
            $(document).on('click', 'a.delete-grouped-invoice', function (e) {
                e.preventDefault();
                var href = $(this).data('href');
                swal({
                    title: LANG.sure,
                    icon: 'warning',
                    buttons: true,
                    dangerMode: true
                }).then(function (willDelete) {
                    if (!willDelete) { return; }
                    $.ajax({
                        method: 'DELETE',
                        url: href,
                        dataType: 'json',
                        data: { _token: $('meta[name="csrf-token"]').attr('content') },
                        success: function (result) {
                            if (result.success === 1) {
                                toastr.success(result.msg);
                                gi_table.ajax.reload();
                            } else {
                                toastr.error(result.msg);
                            }
                        }
                    });
                });
            });
        });
    </script>
@endsection