@extends('layouts.app')
@section('title', __('lang_v1.ledger_discount_report'))

@section('content')
    <section class="content-header">
        <h1 class="tw-text-xl md:tw-text-3xl tw-font-bold tw-text-black">@lang('lang_v1.ledger_discount_report')</h1>
    </section>

    <section class="content">
        <div class="row">
            <div class="col-md-12">
                @component('components.filters', ['title' => __('report.filters')])
                    <div class="col-md-4">
                        <div class="form-group">
                            {!! Form::label('ld_contact_id', 'Client / Fournisseur :') !!}
                            {!! Form::select('ld_contact_id', $contact_dropdown, null, ['class' => 'form-control select2', 'style' => 'width:100%', 'placeholder' => __('lang_v1.all')]) !!}
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="form-group">
                            {!! Form::label('ld_sub_type', 'Type :') !!}
                            {!! Form::select('ld_sub_type', ['sell_discount' => 'Remise client', 'purchase_discount' => 'Remise fournisseur'], null, ['class' => 'form-control select2', 'style' => 'width:100%', 'placeholder' => __('lang_v1.all')]) !!}
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="form-group">
                            {!! Form::label('ld_date_range', __('report.date_range') . ':') !!}
                            {!! Form::text('ld_date_range', null, ['placeholder' => __('lang_v1.select_a_date_range'), 'class' => 'form-control', 'id' => 'ld_date_range', 'readonly']) !!}
                        </div>
                    </div>
                @endcomponent
            </div>
        </div>

        <div class="row">
            <div class="col-md-12">
                @component('components.widget', ['class' => 'box-primary'])
                    <table class="table table-bordered table-striped" id="ledger_discount_table" style="width:100%">
                        <thead>
                        <tr>
                            <th>Date</th>
                            <th>Contact</th>
                            <th>Type</th>
                            <th>Montant</th>
                            <th>Note</th>
                            <th>@lang('messages.action')</th>
                        </tr>
                        </thead>
                        <tfoot>
                        <tr class="bg-gray font-17 footer-total">
                            <td colspan="3" class="text-right"><strong>Total remises clients :</strong></td>
                            <td class="footer_sell_total"></td>
                            <td colspan="2"></td>
                        </tr>
                        <tr class="bg-gray font-17 footer-total">
                            <td colspan="3" class="text-right"><strong>Total remises fournisseurs :</strong></td>
                            <td class="footer_purchase_total"></td>
                            <td colspan="2"></td>
                        </tr>
                        </tfoot>
                    </table>
                @endcomponent
            </div>
        </div>
    </section>

    <div class="modal fade" id="edit_ledger_discount_modal" tabindex="-1" role="dialog"></div>
@endsection

@section('javascript')
    <script>
        $(document).ready(function () {
            $('#ld_contact_id').select2();
            $('#ld_date_range').daterangepicker(dateRangeSettings, function (start, end) {
                $('#ld_date_range').val(start.format(moment_date_format) + ' ~ ' + end.format(moment_date_format));
                ledger_discount_table.ajax.reload();
            });
            $('#ld_date_range').on('cancel.daterangepicker', function () {
                $(this).val('');
                ledger_discount_table.ajax.reload();
            });

            ledger_discount_table = $('#ledger_discount_table').DataTable({
                processing: true,
                serverSide: true,
                order: [[0, 'desc']],
                ajax: {
                    url: '/reports/ledger-discount-report',
                    data: function (d) {
                        if ($('#ld_date_range').val()) {
                            var picker = $('#ld_date_range').data('daterangepicker');
                            d.start_date = picker.startDate.format('YYYY-MM-DD');
                            d.end_date = picker.endDate.format('YYYY-MM-DD');
                        }
                        d.contact_id = $('#ld_contact_id').val();
                        d.sub_type = $('#ld_sub_type').val();
                    }
                },
                columns: [
                    {data: 'transaction_date', name: 'transactions.transaction_date'},
                    {data: 'contact', name: 'contact',searchable: true, orderable: true},
                    {data: 'sub_type', name: 'transactions.sub_type', searchable: false},
                    {data: 'final_total', name: 'transactions.final_total', searchable: false},
                    {data: 'additional_notes', name: 'transactions.additional_notes'},
                    {data: 'action', searchable: false, orderable: false}
                ],
                drawCallback: function () {
                    var json = this.api().ajax.json() || {};
                    $('.footer_sell_total').html(__currency_trans_from_en(json.sell_total || 0, true));
                    $('.footer_purchase_total').html(__currency_trans_from_en(json.purchase_total || 0, true));
                }
            });

            $('#ld_contact_id, #ld_sub_type').change(function () {
                ledger_discount_table.ajax.reload();
            });

            $(document).on('click', '.delete_ledger_discount', function () {
                var href = $(this).data('href');
                swal({
                    title: LANG.sure,
                    icon: 'warning',
                    buttons: true,
                    dangerMode: true,
                }).then(function (confirmed) {
                    if (confirmed) {
                        $.ajax({
                            method: 'DELETE',
                            url: href,
                            dataType: 'json',
                            success: function (result) {
                                if (result.success) {
                                    toastr.success(result.msg);
                                    ledger_discount_table.ajax.reload();
                                } else {
                                    toastr.error(result.msg);
                                }
                            }
                        });
                    }
                });
            });

            $('#edit_ledger_discount_modal').on('hidden.bs.modal', function () {
                ledger_discount_table.ajax.reload(null, false);
            });
        });
    </script>
@endsection