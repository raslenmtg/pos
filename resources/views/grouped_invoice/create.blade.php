@extends('layouts.app')

@section('title', __('lang_v1.add_invoice_group'))

@section('content')
    <section class="content-header">
        <h1 class="tw-text-xl md:tw-text-3xl tw-font-bold tw-text-black">@lang('lang_v1.add_invoice_group')</h1>
    </section>

    <section class="content no-print">

        {{-- 1. Filters --}}
        @component('components.filters', ['title' => __('report.filters'),'closed' => false])
            <div class="col-md-4">
                <div class="form-group">
                    {!! Form::label('gi_create_customer_id', __('sale.customer_name') . ':') !!}
                    <div class="input-group">
                        <span class="input-group-addon"><i class="fa fa-user"></i></span>
                        {!! Form::select('gi_create_customer_id', $customers, null, ['class' => 'form-control select2', 'style' => 'width:100%', 'placeholder' => __('lang_v1.select_customer'), 'id' => 'gi_create_customer_id', 'required']); !!}
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="form-group">
                    {!! Form::label('gi_create_location_id', __('sale.location') . ':') !!}
                    <div class="input-group">
                        <span class="input-group-addon"><i class="fa fa-map-marker"></i></span>
                        {!! Form::select('gi_create_location_id', $business_locations, null, ['class' => 'form-control select2', 'style' => 'width:100%', 'placeholder' => __('lang_v1.all'), 'id' => 'gi_create_location_id']); !!}
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="form-group">
                    {!! Form::label('gi_create_date_range', __('report.date_range') . ':') !!}
                    <div class="input-group">
                        <span class="input-group-addon"><i class="fa fa-calendar"></i></span>
                        {!! Form::text('gi_create_date_range', null, ['placeholder' => __('lang_v1.select_a_date_range'), 'class' => 'form-control', 'readonly', 'id' => 'gi_create_date_range']); !!}
                    </div>
                </div>
            </div>
        @endcomponent

        {{-- 2. Sales selection --}}
        @component('components.widget', ['class' => 'box-primary', 'title' => __('sale.sells')])
            @slot('tool')
                <div class="box-tools">
                    <button type="button" class="tw-dw-btn tw-dw-btn-default tw-dw-btn-sm" id="btn_clear_selection">
                        <i class="fas fa-times"></i> @lang('messages.cancel')
                    </button>
                </div>
            @endslot

            <div class="table-responsive">
                <table class="table table-bordered table-striped ajax_view" id="gi_sales_table" style="width:100%">
                    <thead>
                    <tr>
                        <th style="width:30px;"><input type="checkbox" id="gi_select_all"></th>
                        <th>@lang('messages.date')</th>
                        <th>@lang('sale.invoice_no')</th>
                        <th>@lang('sale.total_amount')</th>
                        <th>@lang('sale.location')</th>
                    </tr>
                    </thead>

                </table>
            </div>
        @endcomponent

        {{-- 3. Invoice details --}}
        @component('components.widget', ['class' => 'box-primary', 'title' => __('lang_v1.generate_grouped_invoice')])
            <div class="row">
                <div class="col-md-4">
                    <div class="form-group">
                        {!! Form::label('gi_create_invoice_date', __('messages.date') . ':') !!}
                        <div class="input-group">
                            <span class="input-group-addon"><i class="fa fa-calendar"></i></span>
                            {!! Form::date('gi_create_invoice_date', \Carbon\Carbon::now()->format('Y-m-d'), ['class' => 'form-control', 'id' => 'gi_create_invoice_date', 'required']); !!}
                        </div>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="form-group">
                        {!! Form::label('gi_create_invoice_no', __('sale.invoice_no') . ':') !!}
                        <div class="input-group">

                            {!! Form::text('gi_create_invoice_no', null, ['class' => 'form-control', 'placeholder' => __('sale.invoice_no'), 'id' => 'gi_create_invoice_no']); !!}
                        <p class="help-block">@lang('lang_v1.keep_blank_to_autogenerate')</p>
                        </div>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="form-group">
                        <label>&nbsp;</label>
                        <div class="alert alert-info tw-mb-0" style="margin-bottom:0; padding:7px 12px;">
                            <i class="fas fa-file-invoice"></i>
                            <span id="gi_selection_text">0 factures sélectionnées</span>
                            &nbsp;-&nbsp;
                            <strong id="gi_selected_total">Total: 0.00</strong>
                        </div>
                    </div>
                </div>
            </div>
            <div class="row">
                <div class="col-md-12 text-right">
                    <button type="button" class="tw-dw-btn tw-dw-btn-primary tw-text-white" id="btn_generate_grouped_invoice" disabled>
                        <i class="fas fa-file-invoice"></i> @lang('lang_v1.generate_grouped_invoice')
                    </button>
                </div>
            </div>
        @endcomponent

    </section>
@endsection

@section('javascript')
    <script type="text/javascript">
        $(document).ready(function () {
            var selected_sales = {};
            var gi_sales_table;
            var btn_label = '<i class="fas fa-file-invoice"></i> @lang("lang_v1.generate_grouped_invoice")';

            function money(v) {
                return __currency_trans_from_en(parseFloat(v) || 0, true);
            }

            function update_selection_bar() {
                var count = 0, total = 0;
                $.each(selected_sales, function (id, amount) {
                    count++;
                    total += amount;
                });
                $('#gi_selection_text').text(count + ' factures sélectionnées');
                $('#gi_selected_total').text('Total: ' + __currency_trans_from_en(total, true, false));
                $('#btn_generate_grouped_invoice').prop('disabled', count === 0);
            }

            function sync_checkboxes() {
                if (!gi_sales_table) { return; }
                var all = true, has_rows = false;
                gi_sales_table.rows({ page: 'current' }).every(function () {
                    var d = this.data();
                    has_rows = true;
                    var checked = selected_sales.hasOwnProperty(d.id);
                    $(this.node()).find('.gi-sale-row').prop('checked', checked);
                    if (!checked) { all = false; }
                });
                $('#gi_select_all').prop('checked', has_rows && all);
            }

            function reset_selection() {
                selected_sales = {};
                update_selection_bar();
                sync_checkboxes();
            }

            gi_sales_table = $('#gi_sales_table').DataTable({
                processing: true,
                serverSide: false,
                autoWidth: true,
                aaSorting: [[1, 'desc']],
                pageLength: 25,
                language: { emptyTable: '@lang("lang_v1.select_customer")' },
                ajax: {
                    url: '{{ action([\App\Http\Controllers\GroupedInvoiceController::class, "create"]) }}',
                    dataSrc: 'data',
                    data: function (d) {
                        d.contact_id = $('#gi_create_customer_id').val();
                        d.location_id = $('#gi_create_location_id').val();
                        if ($('#gi_create_date_range').val()) {
                            var picker = $('#gi_create_date_range').data('daterangepicker');
                            d.start_date = picker.startDate.format('YYYY-MM-DD');
                            d.end_date = picker.endDate.format('YYYY-MM-DD');
                        }
                    }
                },
                columns: [
                    {
                        data: 'id', orderable: false, searchable: false,
                        render: function (data) {
                            return '<input type="checkbox" class="gi-sale-row" value="' + data + '">';
                        }
                    },
                    { data: 'transaction_date', render: function (d, t) {
                            return t === 'display' ? moment(d).format(moment_date_format) : d;
                        } },
                    { data: 'invoice_no' },
                    { data: 'final_total' },
                    { data: 'business_location',orderable: false, searchable: false, },
                ],
                drawCallback: function () {
                    sync_checkboxes();
                }
            });

            function reload_table() {
                reset_selection();
                gi_sales_table.ajax.reload();
            }

            // Filters
            $('#gi_create_date_range').daterangepicker(dateRangeSettings, function (start, end) {
                $('#gi_create_date_range').val(start.format(moment_date_format) + ' ~ ' + end.format(moment_date_format));
                reload_table();
            });
            $('#gi_create_date_range').on('cancel.daterangepicker', function () {
                $(this).val('');
                reload_table();
            });
            $('#gi_create_customer_id, #gi_create_location_id').on('change', reload_table);

            // Selection
            $(document).on('change', '.gi-sale-row', function () {
                var d = gi_sales_table.row($(this).closest('tr')).data();
                if (!d) { return; }
                if ($(this).is(':checked')) {
                    selected_sales[d.id] = parseFloat(d.final_total) || 0;
                } else {
                    delete selected_sales[d.id];
                }
                update_selection_bar();
                sync_checkboxes();
            });

            $('#gi_select_all').on('change', function () {
                var checked = $(this).is(':checked');
                gi_sales_table.rows({ page: 'current' }).data().each(function (d) {
                    if (checked) { selected_sales[d.id] = parseFloat(d.final_total) || 0; }
                    else { delete selected_sales[d.id]; }
                });
                update_selection_bar();
                sync_checkboxes();
            });

            $('#btn_clear_selection').on('click', reset_selection);

            // Print with the business invoice layout (ContactController@printGlobalInvoice)
            function print_invoice(ids, done) {
                $.ajax({
                    method: 'POST',
                    url: '{{ route("contacts.global_invoice", ["__id__"]) }}'.replace('__id__', $('#gi_create_customer_id').val()),
                    dataType: 'json',
                    data: {
                        _token: $('meta[name="csrf-token"]').attr('content'),
                        contact_id: $('#gi_create_customer_id').val(),
                        ids: ids
                    },
                    success: function (result) {
                        if (result.success === 1 && result.receipt && result.receipt.html_content) {
                            var win = window.open('', '_blank', 'width=400,height=600');
                            if (!win) {
                                toastr.error('Veuillez autoriser les popups pour imprimer.');
                                done();
                                return;
                            }
                            win.document.write('<!DOCTYPE html><html><head><title>' + (result.receipt.print_title || 'Facture') + '</title>');
                            win.document.write('<link rel="stylesheet" href="{{ asset('css/app.css') }}">');
                            win.document.write('<style>body{font-size:12px;}</style>');
                            win.document.write('</head><body>');
                            win.document.write(result.receipt.html_content);
                            win.document.write('</body></html>');
                            win.document.close();
                            win.focus();
                            setTimeout(function () {
                                win.print();
                                win.close();
                                done();
                            }, 500);
                        } else {
                            toastr.error(result.msg || 'Impossible de générer la facture.');
                            done();
                        }
                    },
                    error: function () {
                        toastr.error('Erreur lors de l\'impression.');
                        done();
                    }
                });
            }

            // Generate
            $('#btn_generate_grouped_invoice').on('click', function () {
                var ids = Object.keys(selected_sales);
                if (!ids.length) {
                    toastr.warning('Veuillez sélectionner au moins une facture.');
                    return;
                }
                var btn = $(this);
                btn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin"></i> @lang("messages.please_wait")');

                $.ajax({
                    method: 'POST',
                    url: '{{ action([\App\Http\Controllers\GroupedInvoiceController::class, "store"]) }}',
                    dataType: 'json',
                    data: {
                        _token: $('meta[name="csrf-token"]').attr('content'),
                        contact_id: $('#gi_create_customer_id').val(),
                        sale_ids: ids,
                        transaction_date: $('#gi_create_invoice_date').val(),
                        invoice_no: $('#gi_create_invoice_no').val(),
                        location_id: $('#gi_create_location_id').val()
                    },
                    success: function (result) {
                        if (result.success !== 1) {
                            btn.prop('disabled', false).html(btn_label);
                            toastr.error(result.msg);
                            return;
                        }
                        toastr.success(result.msg);

                        print_invoice(ids, function () {
                            window.location.href = '{{ action([\App\Http\Controllers\GroupedInvoiceController::class, "index"]) }}';
                        });
                    },
                    error: function () {
                        btn.prop('disabled', false).html(btn_label);
                        toastr.error('Erreur lors de la création de la facture groupée.');
                    }
                });
            });
        });
    </script>
@endsection