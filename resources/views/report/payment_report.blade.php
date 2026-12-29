@extends('layouts.app')
@section('title', __('lang_v1.payment_report'))

@section('content')
<section class="content-header">
    <h1 class="tw-text-xl md:tw-text-3xl tw-font-bold tw-text-black">@lang('lang_v1.payment_report')</h1>
</section>
<section class="content no-print">
    <div class="row">
        <div class="col-md-12">
            @component('components.filters', ['title' => __('report.filters')])
                {!! Form::open(['url' => '#', 'method' => 'get', 'id' => 'payment_report_form']) !!}
                <div class="col-md-3">
                    <div class="form-group">
                        {!! Form::label('payment_category', __('lang_v1.type') . ':') !!}
                        {!! Form::select('payment_category', ['all' => __('messages.all'), 'sell' => __('lang_v1.sell_payment'), 'advance' => __('lang_v1.advance_payment_report')], 'all', ['class' => 'form-control select2', 'style' => 'width:100%']) !!}
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="form-group">
                        {!! Form::label('customer_id', __('contact.customer') . ':') !!}
                        <div class="input-group">
                            <span class="input-group-addon"><i class="fa fa-user"></i></span>
                            {!! Form::select('customer_id', $customers, null, ['class' => 'form-control select2', 'style' => 'width:100%', 'placeholder' => __('messages.all')]) !!}
                        </div>
                    </div>
                </div>
                <div class="col-md-3" id="payment_report_location_filter">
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
                        {!! Form::select('customer_group_filter', $customer_groups, null, ['class' => 'form-control select2', 'style' => 'width:100%', 'placeholder' => __('messages.all')]) !!}
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="form-group">
                        {!! Form::label('pr_date_filter', __('report.date_range') . ':') !!}
                        {!! Form::text('date_range', null, ['placeholder' => __('lang_v1.select_a_date_range'), 'class' => 'form-control', 'id' => 'pr_date_filter', 'readonly']) !!}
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
                    <table class="table table-bordered table-striped" id="payment_report_table">
                        <thead>
                            <tr>
                                <th>@lang('purchase.ref_no')</th>
                                <th>@lang('cash_receipt.payment_date')</th>
                                <th>@lang('sale.amount')</th>
                                <th>@lang('contact.customer')</th>
                                <th>@lang('lang_v1.contact_id')</th>
                                <th>@lang('lang_v1.customer_group')</th>
                                <th>@lang('cash_receipt.payment_method')</th>
                                <th>@lang('sale.invoice_no')</th>
                                <th>@lang('lang_v1.type')</th>
                                <th>@lang('messages.action')</th>
                            </tr>
                        </thead>
                        <tfoot>
                            <tr class="bg-gray font-17 footer-total text-center">
                                <td colspan="2"><strong>@lang('sale.total'):</strong></td>
                                <td><span class="display_currency" id="payment_report_total" data-currency_symbol="true"></span></td>
                                <td colspan="7"></td>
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
    var paymentReportTable;

    function reloadPaymentReport() {
        if (paymentReportTable) paymentReportTable.ajax.reload();
    }

    $('#pr_date_filter').daterangepicker(dateRangeSettings, function (start, end) {
        $('#pr_date_filter').val(start.format(moment_date_format) + ' ~ ' + end.format(moment_date_format));
        reloadPaymentReport();
    });
    $('#pr_date_filter').on('cancel.daterangepicker', function () {
        $(this).val('');
        reloadPaymentReport();
    });

    paymentReportTable = $('#payment_report_table').DataTable({
        processing: true,
        serverSide: true,
        fixedHeader: false,
        aaSorting: [[1, 'desc']],
        ajax: {
            url: "{{ route('reports.payment') }}",
            data: function (d) {
                var start = '', end = '';
                if ($('#pr_date_filter').val()) {
                    start = $('#pr_date_filter').data('daterangepicker').startDate.format('YYYY-MM-DD');
                    end = $('#pr_date_filter').data('daterangepicker').endDate.format('YYYY-MM-DD');
                }
                d.payment_category = $('#payment_category').val();
                d.customer_id = $('#customer_id').val();
                d.location_id = $('#location_id').val();
                d.payment_types = $('#payment_types').val();
                d.customer_group_id = $('#customer_group_filter').val();
                d.start_date = start;
                d.end_date = end;
            }
        },
        columns: [
            { data: 'payment_ref_no', name: 'payment_rows.payment_ref_no' },
            { data: 'paid_on', name: 'payment_rows.paid_on' },
            { data: 'amount', name: 'payment_rows.amount' },
            { data: 'customer', name: 'customer', orderable: false, searchable: true },
            { data: 'contact_id', name: 'payment_rows.contact_id', orderable: false, searchable: true },
            { data: 'customer_group', name: 'payment_rows.customer_group', orderable: false, searchable: true },
            { data: 'method', name: 'payment_rows.method' },
            { data: 'invoice_no', name: 'payment_rows.invoice_no', orderable: false, searchable: true, defaultContent: '' },
            { data: 'payment_category', name: 'payment_rows.payment_category', orderable: false, searchable: false },
            { data: 'action', orderable: false, searchable: false }
        ],
        fnDrawCallback: function () {
            var total = 0;
            $('#payment_report_table .paid-amount').each(function () {
                total += parseFloat($(this).data('orig-value')) || 0;
            });
            $('#payment_report_total').text(total);
            __currency_convert_recursively($('#payment_report_table'));
        }
    });

    $('#payment_category').on('change', function () {
        var isAdvance = $(this).val() === 'advance';
        $('#payment_report_location_filter').toggle(!isAdvance);

        // An advance payment has no location. Clear a previously selected location
        // so switching back to All does not silently hide advance payments.
        if (isAdvance && $('#location_id').val()) {
            $('#location_id').val('').trigger('change');
        } else {
            reloadPaymentReport();
        }
    });
    $('#customer_id, #location_id, #payment_types, #customer_group_filter').on('change', reloadPaymentReport);
    $('#payment_report_location_filter').toggle($('#payment_category').val() !== 'advance');
});
</script>
@endsection
