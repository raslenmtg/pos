@extends('layouts.app')
@section('title', __('lang_v1.advance_payment_report'))

@section('content')
    <section class="content-header">
        <h1 class="tw-text-xl md:tw-text-3xl tw-font-bold tw-text-black">@lang('lang_v1.advance_payment_report')</h1>
    </section>

    <section class="content no-print">
        <div class="row">
            <div class="col-md-12">
                @component('components.filters', ['title' => __('report.filters')])
                    {!! Form::open(['url' => '#', 'method' => 'get', 'id' => 'advance_payment_report_form']) !!}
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
                            {!! Form::label('payment_types', __('cash_receipt.payment_method') . ':') !!}
                            <div class="input-group">
                                <span class="input-group-addon"><i class="fas fa-money-bill-alt"></i></span>
                                {!! Form::select('payment_types', $payment_types, null, ['class' => 'form-control select2', 'placeholder' => __('messages.all'), 'style' => 'width:100%']) !!}
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="form-group">
                            {!! Form::label('customer_group_filter', __('lang_v1.customer_group') . ':') !!}
                            <div class="input-group">
                                <span class="input-group-addon"><i class="fa fa-users"></i></span>
                                {!! Form::select('customer_group_filter', $customer_groups, null, ['class' => 'form-control select2', 'style' => 'width:100%']) !!}
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="form-group">
                            {!! Form::label('apr_date_filter', __('report.date_range') . ':') !!}
                            {!! Form::text('date_range', null, ['placeholder' => __('lang_v1.select_a_date_range'), 'class' => 'form-control', 'id' => 'apr_date_filter', 'readonly']) !!}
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
                        <table class="table table-bordered table-striped" id="advance_payment_report_table">
                            <thead>
                            <tr>
                                <th>@lang('purchase.ref_no')</th>
                                <th>@lang('lang_v1.payment_date')</th>
                                <th>@lang('lang_v1.paid_amount')</th>
                                <th>@lang('contact.customer')</th>
                                <th>@lang('lang_v1.contact_id')</th>
                                <th>@lang('lang_v1.customer_group')</th>
                                <th>@lang('cash_receipt.payment_method')</th>
                                <th>@lang('messages.action')</th>
                            </tr>
                            </thead>
                            <tfoot>
                            <tr class="bg-gray font-17 footer-total text-center">
                                <td colspan="2"><strong>@lang('sale.total'):</strong></td>
                                <td><span class="display_currency" id="footer_total_amount" data-currency_symbol="true"></span></td>
                                <td colspan="5"></td>
                            </tr>
                            </tfoot>
                        </table>
                    </div>
                @endcomponent
            </div>
        </div>
    </section>

    <div class="modal fade view_register" tabindex="-1" role="dialog" aria-labelledby="gridSystemModalLabel"></div>
@endsection

@section('javascript')
    <script src="{{ asset('js/payment.js?v=' . $asset_v) }}"></script>
    <script>
        $(document).ready(function () {
            // date range picker
            $('#apr_date_filter').daterangepicker(dateRangeSettings, function (start, end) {
                $('#apr_date_filter').val(start.format(moment_date_format) + ' ~ ' + end.format(moment_date_format));
                advance_payment_table.ajax.reload();
            });
            $('#apr_date_filter').on('cancel.daterangepicker', function () {
                $(this).val('');
                advance_payment_table.ajax.reload();
            });

            var advance_payment_table = $('#advance_payment_report_table').DataTable({
                processing: true,
                serverSide: true,
                aaSorting: [[1, 'desc']],
                ajax: {
                    url: "{{ route('reports.advance_payment') }}",
                    data: function (d) {
                        var start = '', end = '';
                        if ($('#apr_date_filter').val()) {
                            start = $('#apr_date_filter').data('daterangepicker').startDate.format('YYYY-MM-DD');
                            end = $('#apr_date_filter').data('daterangepicker').endDate.format('YYYY-MM-DD');
                        }
                        d.start_date = start;
                        d.end_date = end;
                        d.customer_id = $('#customer_id').val();
                        d.payment_types = $('#payment_types').val();
                        d.customer_group_id = $('#customer_group_filter').val();
                    }
                },
                columns: [
                    { data: 'payment_ref_no', name: 'transaction_payments.payment_ref_no' },
                    { data: 'paid_on', name: 'transaction_payments.paid_on' },
                    { data: 'amount', name: 'transaction_payments.amount' },
                    { data: 'customer', name: 'customer' },
                    { data: 'contact_id', name: 'c.contact_id' },
                    { data: 'customer_group', name: 'CG.name' },
                    { data: 'method', name: 'transaction_payments.method' },
                    { data: 'action', orderable: false, searchable: false }
                ],
                fnDrawCallback: function () {
                    var sumAmount = 0;
                    $('#advance_payment_report_table .paid-amount').each(function () {
                        sumAmount += parseFloat($(this).data('orig-value')) || 0;
                    });
                    $('#footer_total_amount').text(sumAmount);
                    __currency_convert_recursively($('#advance_payment_report_table'));
                }
            });

            $('#customer_id, #payment_types, #customer_group_filter').on('change', function () {
                advance_payment_table.ajax.reload();
            });
        });
    </script>
@endsection