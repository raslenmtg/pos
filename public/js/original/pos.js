var global_brand_id = null, global_p_category_id = null;

function set_payment_type_dropdown() {
    var e = $('#location_id').data('default_payment_accounts');
    for (var t in e = e || [], enabled_payment_types = [], e) e[t] && e[t].is_enabled && enabled_payment_types.push(t);
    enabled_payment_types.length && $('.payment_types_dropdown > option').each((function() {
        $(this).val() && 'advance' != $(this).val() && (-1 != enabled_payment_types.indexOf($(this).val()) ? $(this).removeClass('hide') : $(this).addClass('hide'));
    }));
}

function get_featured_products() {
    var e = $('#location_id').val();
    e && $('#featured_products_box').length > 0 ? $.ajax({
        method: 'GET',
        url: '/sells/pos/get-featured-products/' + e,
        dataType: 'html',
        success: function(e) {
            e ? ($('#feature_product_div').removeClass('hide'), $('#featured_products_box').html(e)) : ($('#feature_product_div').addClass('hide'), $('#featured_products_box').html(''));
        },
    }) : ($('#feature_product_div').addClass('hide'), $('#featured_products_box').html(''));
}

function get_product_suggestion_list(e, t, a, n = null, _ = null, i = null) {
    if (0 == $('div#product_list_body').length) return !1;
    null == n && (n = '/sells/pos/get-product-suggestion'), $('#suggestion_page_loader').fadeIn(700);
    var o = $('input#suggestion_page').val();
    if (1 == o && $('div#product_list_body').html(''), $('div#product_list_body').find('input#no_products_found').length > 0) return $('#suggestion_page_loader').fadeOut(700), !1;
    $.ajax({
        method: 'GET',
        url: n,
        data: { category_id: e, brand_id: t, location_id: a, page: o, is_enabled_stock: _, repair_model_id: i },
        dataType: 'html',
        success: function(e) {
            $('div#product_list_body').append(e), $('#suggestion_page_loader').fadeOut(700);
        },
    });
}

function get_recent_transactions(e, t) {
    if (0 == t.length) return !1;
    var a = $('#transaction_sub_type').val();
    $.ajax({
        method: 'GET',
        url: '/sells/pos/get-recent-transactions',
        data: { status: e, transaction_sub_type: a },
        dataType: 'html',
        success: function(e) {
            t.html(e), __currency_convert_recursively(t);
        },
    });
}

function pos_product_row(e = null, t = null, a = null, n = 1) {
    var _ = 0, i = !0;
    if (null != e && $('#item_addition_method').length && (_ = $('#item_addition_method').val()), 0 == _) i = !0; else {
        var o = !1;
        $('#pos_table tbody').find('tr').each((function() {
            var t = $(this).find('.row_variation_id').val(), a = $(this).find('.enable_sr_no').val(), n = !1;
            if ($(this).find('input.modifiers_exist').length > 0 && (n = !0), t == e && '1' !== a && !n && !o) {
                i = !1, o = !0, qty_element = $(this).find('.pos_quantity');
                var _ = __read_number(qty_element);
                __write_number(qty_element, _ + 1), qty_element.change(), round_row_to_iraqi_dinnar($(this)), $('input#search_product').focus().select();
            }
        }));
    }
    if (i) {
        var r = $('input#product_row_count').val(), s = $('input#location_id').val(), l = $('select#customer_id').val(),
            d = !1;
        $('input[name="is_direct_sale"]').length > 0 && 1 == $('input[name="is_direct_sale"]').val() && (d = !0);
        var c = !1;
        $('#disable_qty_alert').length && (c = !0);
        var u = !(!$('#sale_type').length || 'sales_order' != $('#sale_type').val()), p = '';
        $('#price_group').length > 0 && (p = parseInt($('#price_group').val())), $('#default_price_group').length > 0 && '' === p && (p = $('#default_price_group').val()), $('#types_of_service_price_group').length > 0 && $('#types_of_service_price_group').val() && (p = $('#types_of_service_price_group').val());
        var m = !1;
        !$('#status') || 'quotation' != $('#status').val() && 'draft' != $('#status').val() || (m = !0);
        var f = !1;
        $('input[name="is_serial_no"]').length > 0 && 1 == $('input[name="is_serial_no"]').val() && (f = !0), $.ajax({
            method: 'GET',
            url: '/sells/pos/get_product_row/' + e + '/' + s,
            async: !1,
            data: {
                product_row: r,
                customer_id: l,
                is_direct_sell: d,
                is_serial_no: f,
                price_group: p,
                purchase_line_id: t,
                weighing_scale_barcode: a,
                quantity: n,
                is_sales_order: u,
                disable_qty_alert: c,
                is_draft: m,
            },
            dataType: 'json',
            success: function(e) {
                if (e.success) {
                    $('table#pos_table tbody').append(e.html_content).find('input.pos_quantity'), $('input#product_row_count').val(parseInt(r) + 1);
                    var t = $('table#pos_table tbody').find('tr').last();
                    pos_each_row(t);
                    var a = __read_number(t.find('input.pos_line_total'));
                    if (t.find('span.pos_line_total_text').text(a), pos_total_row(), __getUnitMultiplier(t) > 1 && t.find('select.sub_unit').trigger('change'), '1' == e.enable_sr_no) $('table#pos_table tbody').find('tr').last().find('.row_edit_product_price_model').modal('show');
                    round_row_to_iraqi_dinnar(t), __currency_convert_recursively(t), $('input#search_product').focus().select(), e.html_modifier && $('table#pos_table tbody').find('tr').last().find('td:first').append(e.html_modifier), $('.pos_product_div').animate({ scrollTop: $('.pos_product_div').prop('scrollHeight') }, 1e3);
                } else toastr.error(e.msg), $('input#search_product').focus().select();
            },
        });
    }
}

function pos_each_row(e) {
    __read_number(e.find('input.pos_unit_price'));
    var t = calculate_discounted_unit_price(e), a = e.find('select.tax_id').find(':selected').data('rate'),
        n = t + __calculate_amount('percentage', a, t);
    if (__write_number(e.find('input.pos_unit_price_inc_tax'), n), __read_number(e.find('input.row_discount_amount')) > 0) {
        var _ = __read_number(e.find('input.pos_quantity')) * n;
        __write_number(e.find('input.pos_line_total'), _);
    }
    // item_tax is stored as a line total, not a per-unit amount.
    // Always overwrite it so price/tax decreases (including zero tax) cannot leave stale values.
    var i = (n - t) * __read_number(e.find('input.pos_quantity'));
    __write_number(e.find('input.item_tax'), i);
}

function pos_total_row() {
    var e = 0, t = get_subtotal();
    $('table#pos_table tbody tr').each((function() {
        e += __read_number($(this).find('input.pos_quantity'));
    })), $('span#shipping_charges_amount').text(__currency_trans_from_en(__read_number($('input#shipping_charges_modal')), !1)), $('span.total_quantity').each((function() {
        $(this).html(__number_f(e));
    })), $('span.price_total').html(__currency_trans_from_en(t, !1)), calculate_billing_details(t), $('input[name="is_serial_no"]').length > 0 && 1 == $('input[name="is_serial_no"]').val() && update_serial_no();
}

function get_subtotal() {
    var e = 0;
    return $('table#pos_table tbody tr').each((function() {
        e += __read_number($(this).find('input.pos_line_total'));
    })), $('input.modifiers_price').each((function() {
        var t = __read_number($(this)), a = $(this).closest('.product_modifier').find('.modifiers_quantity').val();
        e += t * a;
    })), e;
}

function calculate_billing_details(e) {
    var t = pos_discount(e);
    $('#reward_point_enabled').length && (total_customer_reward = $('#rp_redeemed_amount').val(), t = parseFloat(t) + parseFloat(total_customer_reward), $('input[name="is_direct_sale"]').length <= 0 && $('span#total_discount').text(__currency_trans_from_en(t, !1)));
    var a = pos_order_tax(e, t), n = __read_number($('input#shipping_charges')), _ = 0;
    $('input#additional_expense_value_1').length > 0 && (_ += __read_number($('input#additional_expense_value_1'))), $('input#additional_expense_value_2').length > 0 && (_ += __read_number($('input#additional_expense_value_2'))), $('input#additional_expense_value_3').length > 0 && (_ += __read_number($('input#additional_expense_value_3'))), $('input#additional_expense_value_4').length > 0 && (_ += __read_number($('input#additional_expense_value_4')));
    var i = 0;
    $('#types_of_service_id').length > 0 && $('#types_of_service_id').val() && (i = __calculate_amount($('#packing_charge_type').val(), __read_number($('input#packing_charge')), e), $('#packing_charge_text').text(__currency_trans_from_en(i, !1)));
    var o = e + a - t + n + i + _,
        r = $('#amount_rounding_method').val() ? parseFloat($('#amount_rounding_method').val()) : 0, s = __round(o, r),
        l = s.number, d = s.diff;
    0 != d ? $('span#round_off_text').text(__currency_trans_from_en(d, !1)) : $('span#round_off_text').text(0), $('input#round_off_amount').val(d), __write_number($('input#final_total_input'), l);
    var c = 1;
    $('#exchange_rate').length > 0 && $('#exchange_rate').val() && (c = __read_number($('#exchange_rate')));
    var u = l * c;
    $('span#total_payable').text(__currency_trans_from_en(u, !1)), $('span.total_payable_span').text(__currency_trans_from_en(l, !0)), 0 == $('form#edit_pos_sell_form').length && 0 == $('form#edit_sell_form').length && __write_number($('.payment-amount').first(), l), $(document).trigger('invoice_total_calculated'), calculate_balance_due();
}

function pos_discount(e) {
    var t = $('#discount_type').val(), a = __read_number($('#discount_amount')), n = __calculate_amount(t, a, e);
    return $('span#total_discount').text(__currency_trans_from_en(n, !1)), n;
}

function pos_order_tax(e, t) {
    var a = $('#tax_rate_id').val(), n = __read_number($('#tax_calculation_amount')), _ = e - t, i = 0,
        o = __read_number($('#timbre_value'));

    // Counter-sale timbre is controlled by its dedicated POS setting.
    // Keep the business-wide timbre behavior unchanged for all other sales.
    var is_counter_sale = $('input[name="counter_sale"]').is(':checked');
    var counter_sale_timbre_enabled = $('#counter_sale_timbre_enabled').val() == '1';
    if (is_counter_sale && !counter_sale_timbre_enabled) {
        o = 0;
    }

    return o > 0 && (i += o), a && (i += __calculate_amount('percentage', n, _)), $('span#order_tax').text(__currency_trans_from_en(i, !1)), i;
}

function calculate_balance_due() {
    var e = __read_number($('#final_total_input')), t = 0;
    $('#payment_rows_div').find('.payment-amount').each((function() {
        parseFloat($(this).val()) && (t += __read_number($(this)));
    }));
    var a = e - t, n = 0;
    a < 0 || Math.abs(a) < .05 ? (__write_number($('input#change_return'), -1 * a), $('span.change_return_span').text(__currency_trans_from_en(-1 * a, !0)), n = -1 * a, a = 0) : (__write_number($('input#change_return'), 0), $('span.change_return_span').text(__currency_trans_from_en(0, !0)), n = 0), 0 !== n ? $('#change_return_payment_data').removeClass('hide') : $('#change_return_payment_data').addClass('hide'), __write_number($('input#total_paying_input'), t), $('span.total_paying').text(__currency_trans_from_en(t, !0)), __write_number($('input#in_balance_due'), a), $('span.balance_due').text(__currency_trans_from_en(a, !0)), __highlight(-1 * a, $('span.balance_due')), __highlight(-1 * n, $('span.change_return_span'));
}

function isValidPosForm() {
    return flag = !0, $('span.error').remove(), null == $('select#customer_id').val() && (flag = !1, error = '<span class="error">' + LANG.required + '</span>', $(error).insertAfter($('select#customer_id').parent('div'))), 0 == $('tr.product_row').length && (flag = !1, error = '<span class="error">' + LANG.no_products + '</span>', $(error).insertAfter($('input#search_product').parent('div'))), flag;
}

function reset_pos_form() {
    if ($('form#edit_pos_sell_form').length > 0) return setTimeout((function() {
        window.location = $('input#pos_redirect_url').val();
    }), 4e3), !0;
    var counter_sale_was_checked = $('input[name="counter_sale"]').is(':checked');
    $('#repair_defects').length > 0 && tagify_repair_defects.removeAllTags(), pos_form_obj[0] && pos_form_obj[0].reset(), sell_form[0] && sell_form[0].reset();
    var $counter_sale = $('input[name="counter_sale"]');
    if ($counter_sale.length) {
        $counter_sale.prop('checked', counter_sale_was_checked);
        $counter_sale.iCheck(counter_sale_was_checked ? 'check' : 'uncheck');
    }
    set_default_customer(), set_location(), $('tr.product_row').remove(), $('span.total_quantity, span.price_total, span#total_discount, span#order_tax, span#total_payable, span#shipping_charges_amount').text(0), $('span.total_payable_span', 'span.total_paying', 'span.balance_due').text(0), $('#modal_payment').find('.remove_payment_row').each((function() {
        $(this).closest('.payment_row').remove();
    })), $('#is_credit_sale').length && $('#is_credit_sale').val(0), __write_number($('input#discount_amount'), $('input#discount_amount').data('default')), $('input#discount_type').val($('input#discount_type').data('default')), $('input#tax_rate_id').val($('input#tax_rate_id').data('default')), __write_number($('input#tax_calculation_amount'), $('input#tax_calculation_amount').data('default')), $('select.payment_types_dropdown').val('cash').trigger('change'), $('#price_group').trigger('change'), __write_number($('input#shipping_charges'), $('input#shipping_charges').data('default')), $('input#shipping_details').val($('input#shipping_details').data('default')), $('input#shipping_address, input#shipping_status, input#delivered_to').val(''), $('input#is_recurring').length > 0 && $('input#is_recurring').iCheck('update'), $('#invoice_layout_id').length > 0 && $('#invoice_layout_id').trigger('change'), $('span#round_off_text').text(0), $('#repair_device_id').length > 0 && $('#repair_device_id').val('').trigger('change'), $('#status').length > 0 && $('#status').is(':visible') && $('#status').val('').trigger('change'), $('#transaction_date').length > 0 && $('#transaction_date').data('DateTimePicker').date(moment()), $('.paid_on').length > 0 && $('.paid_on').each((function() {
        var e = $(this).data('DateTimePicker');
        e && e.date(moment());
    })), $('#commission_agent').length > 0 && $('#commission_agent').val('').trigger('change'), $('.contact_due_text').find('span').text(''), $('.contact_due_text').addClass('hide'), pos_total_row(), $(document).trigger('sell_form_reset');
}

function set_default_customer() {
    var default_customer_id = $('#default_customer_id').val();
    var default_customer_name = $('#default_customer_name').val();
    var default_customer_balance = $('#default_customer_balance').val();
    var default_customer_address = $('#default_customer_address').val();
    var is_export = $('#default_customer_is_export').val();

    if (default_customer_id) {
        if ($('select#customer_id').find("option[value='" + default_customer_id + "']").length) {
            $('select#customer_id').val(default_customer_id).trigger('change');
        } else {
            // Create a DOM Option and pre-select by default
            var newOption = new Option(default_customer_name, default_customer_id, true, true);
            // Append it to the select
            $('select#customer_id').append(newOption).trigger('change');
        }
    }

    // Set other fields
    $('#advance_balance_text').text(__currency_trans_from_en(default_customer_balance), !0);
    $('#advance_balance').val(default_customer_balance);
    $('#shipping_address_modal').val(default_customer_address);
    if (default_customer_address) {
        $('#shipping_address').val(default_customer_address);
    }

    if ($('#default_selling_price_group').length) {
        $('#price_group').val($('#default_selling_price_group').val());
        $('#price_group').change();
    }

    if ($('textarea#repair_defects').length > 0 && !customer_set) {
        let e = [];
        $('input#pos_repair_defects_suggestion').length > 0 && $('input#pos_repair_defects_suggestion').val().length > 2 && (e = JSON.parse($('input#pos_repair_defects_suggestion').val()));
        let t = document.querySelector('textarea#repair_defects');
        tagify_repair_defects = new Tagify(t, {
            whitelist: e,
            maxTags: 100,
            dropdown: { maxItems: 100, classname: 'tags-look', enabled: 0, closeOnSelect: !1 },
        });
    }

    customer_set = !0;

    if(default_customer_id && is_export == 1){
        if(!$('#timbre_value').data('original-val')){
            $('#timbre_value').data('original-val', $('#timbre_value').val());
        }
        $('#timbre_value').val(0);
        $('#timbre_label').addClass('hide');
        if(typeof pos_total_row == 'function'){
            pos_total_row();
        }
    }
}

function set_location() {
    1 == $('select#select_location_id').length && ($('input#location_id').val($('select#select_location_id').val()), $('input#location_id').data('receipt_printer_type', $('select#select_location_id').find(':selected').data('receipt_printer_type')), $('input#location_id').data('default_payment_accounts', $('select#select_location_id').find(':selected').data('default_payment_accounts')), $('input#location_id').attr('data-default_price_group', $('select#select_location_id').find(':selected').data('default_price_group'))), $('input#location_id').val() ? $('input#search_product').prop('disabled', !1).focus() : $('input#search_product').prop('disabled', !0), initialize_printer();
}

function initialize_printer() {
    'printer' == $('input#location_id').data('receipt_printer_type') && initializeSocket();
}

function round_row_to_iraqi_dinnar(e) {
    if (iraqi_selling_price_adjustment) {
        var t = e.find('input.pos_unit_price_inc_tax'), a = round_to_iraqi_dinnar(__read_number(t));
        __write_number(t, a), t.change();
    }
}

function pos_print(e) {
    if ('' != e.html_content) {
        var t = document.title;
        void 0 !== e.print_title && (document.title = e.print_title), $('#receipt_section').html(e.html_content), __currency_convert_recursively($('#receipt_section')), __print_receipt('receipt_section'), setTimeout((function() {
            document.title = t;
        }), 1200);
    }
}

function calculate_discounted_unit_price(e) {
    var t = __read_number(e.find('input.pos_unit_price')), a = t, n = e.find('select.row_discount_type').val(),
        _ = __read_number(e.find('input.row_discount_amount'));
    return _ && (a = 'fixed' == n ? t - _ : __substract_percent(t, _)), a;
}

function get_unit_price_from_discounted_unit_price(e, t) {
    var a = t, n = e.find('select.row_discount_type').val(), _ = __read_number(e.find('input.row_discount_amount'));
    return _ && (a = 'fixed' == n ? t + _ : __get_principle(t, _, !0)), a;
}

function getCustomerRewardPoints() {
    if ($('#reward_point_enabled').length <= 0) return !1;
    if (!(!$('form#edit_sell_form').length && !$('form#edit_pos_sell_form').length) && !customer_set) return !1;
    var e = $('#customer_id').val();
    $.ajax({
        method: 'POST',
        url: '/sells/pos/get-reward-details',
        data: { customer_id: e },
        dataType: 'json',
        success: function(e) {
            $('#available_rp').text(e.points), $('#rp_redeemed_modal').data('max_points', e.points), updateRedeemedAmount(), $('#rp_redeemed_amount').change();
        },
    });
}

function updateRedeemedAmount(e) {
    var t = $('#rp_redeemed_modal').val().trim(),
        a = (t = '' == t ? 0 : parseInt(t)) * parseFloat($('#rp_redeemed_modal').data('amount_per_unit_point'));
    $('#rp_redeemed_amount_text').text(__currency_trans_from_en(a, !0)), $('#rp_redeemed').val(t), $('#rp_redeemed_amount').val(a);
}

function isValidatRewardPoint() {
    var e = $('#rp_redeemed_modal'), t = e.val().trim();
    t = '' == t ? 0 : parseInt(t);
    var a = parseInt(e.data('max_points')), n = !0, _ = '';
    if (0 == t) return { is_valid: n, msg: _ };
    var i = $('input#rp_name').val();
    t > a && (n = !1, _ = __translate('max_rp_reached_error', { max_points: a, rp_name: i }));
    var o = parseFloat(e.data('min_order_total'));
    return __read_number($('#final_total_input')) < o && (n = !1, _ = __translate('min_order_total_error', {
        min_order: __currency_trans_from_en(o, !0),
        rp_name: i,
    })), { is_valid: n, msg: _ };
}

function adjustComboQty(e) {
    if ('combo' == e.find('input.product_type').val()) {
        var t = __read_number(e.find('input.pos_quantity')), a = __getUnitMultiplier(e);
        e.find('input.combo_product_qty').each((function() {
            $(this).val($(this).data('unit_quantity') * t * a);
        }));
    }
}

function disable_pos_form_actions() {
    if (!window.navigator.onLine) return !1;
    $('div.pos-processing').show(), $('#pos-save').attr('disabled', 'true'), $('div.pos-form-actions').find('button').attr('disabled', 'true');
}

function enable_pos_form_actions() {
    $('div.pos-processing').hide(), $('#pos-save').removeAttr('disabled'), $('div.pos-form-actions').find('button').removeAttr('disabled');
}

function validate_discount_field() {
    discount_element = $('#discount_amount_modal'), discount_type_element = $('#discount_type_modal'), ($('#add_sell_form').length || $('#edit_sell_form').length) && (discount_element = $('#discount_amount'), discount_type_element = $('#discount_type'));
    var e = parseFloat(discount_element.data('max-discount'));
    if ('' == discount_element.val() || isNaN(e)) discount_element.rules('remove', 'max-value'); else {
        if ('fixed' == discount_type_element.val()) {
            var t = get_subtotal();
            e = __calculate_amount('percentage', e, t);
        }
        discount_element.rules('add', {
            'max-value': e,
            messages: { 'max-value': discount_element.data('max-discount-error_msg') },
        });
    }
    discount_element.trigger('change');
}

function update_shipping_address(e) {
    if ($('#shipping_address_div').length) {
        var t = '';
        e.supplier_business_name && (t += e.supplier_business_name), e.name && (t += ',<br>' + e.name), e.text && (t += ',<br>' + e.text), t += ',<br>' + e.shipping_address, $('#shipping_address_div').html(t);
    }
    if ($('#billing_address_div').length) {
        var a = [];
        e.supplier_business_name && a.push(e.supplier_business_name), e.name && a.push('<br>' + e.name), e.text && a.push('<br>' + e.text), e.address_line_1 && a.push('<br>' + e.address_line_1), e.address_line_2 && a.push('<br>' + e.address_line_2), e.city && a.push('<br>' + e.city), e.state && a.push(e.state), e.country && a.push(e.country), e.zip_code && a.push('<br>' + e.zip_code);
        var n = a.join(', ');
        $('#billing_address_div').html(n);
    }
    if ($('#shipping_custom_field_1').length) {
        let t = null != e.shipping_custom_field_details ? e.shipping_custom_field_details.shipping_custom_field_1 : '';
        $('#shipping_custom_field_1').val(t);
    }
    if ($('#shipping_custom_field_2').length) {
        let t = null != e.shipping_custom_field_details ? e.shipping_custom_field_details.shipping_custom_field_2 : '';
        $('#shipping_custom_field_2').val(t);
    }
    if ($('#shipping_custom_field_3').length) {
        let t = null != e.shipping_custom_field_details ? e.shipping_custom_field_details.shipping_custom_field_3 : '';
        $('#shipping_custom_field_3').val(t);
    }
    if ($('#shipping_custom_field_4').length) {
        let t = null != e.shipping_custom_field_details ? e.shipping_custom_field_details.shipping_custom_field_4 : '';
        $('#shipping_custom_field_4').val(t);
    }
    if ($('#shipping_custom_field_5').length) {
        let t = null != e.shipping_custom_field_details ? e.shipping_custom_field_details.shipping_custom_field_5 : '';
        $('#shipping_custom_field_5').val(t);
    }
//    e.is_export ? ($('#is_export').prop('checked', !0), $('div.export_div').show(), $('#export_custom_field_1').length && $('#export_custom_field_1').val(e.export_custom_field_1), $('#export_custom_field_2').length && $('#export_custom_field_2').val(e.export_custom_field_2), $('#export_custom_field_3').length && $('#export_custom_field_3').val(e.export_custom_field_3), $('#export_custom_field_4').length && $('#export_custom_field_4').val(e.export_custom_field_4), $('#export_custom_field_5').length && $('#export_custom_field_5').val(e.export_custom_field_5), $('#export_custom_field_6').length && $('#export_custom_field_6').val(e.export_custom_field_6)) : ($('#export_custom_field_1, #export_custom_field_2, #export_custom_field_3, #export_custom_field_4, #export_custom_field_5, #export_custom_field_6').val(''), $('#is_export').prop('checked', !1), $('div.export_div').hide()), $('#shipping_address_modal').val(e.shipping_address), $('#shipping_address').val(e.shipping_address);
}

function get_sales_orders() {
    if ($('#sales_order_ids').length) {
        if ($('#sales_order_ids').hasClass('not_loaded')) return $('#sales_order_ids').removeClass('not_loaded'), !1;
        var e = $('select#customer_id').val(), t = $('input#location_id').val();
        $.ajax({
            url: '/get-sales-orders/' + e + '?location_id=' + t, dataType: 'json', success: function(e) {
                $('#sales_order_ids').select2('destroy').empty().select2({ data: e }), $('table#pos_table tbody').find('tr').each((function() {
                    void 0 !== $(this).data('so_id') && $(this).remove();
                })), pos_total_row();
            },
        });
    }
}

function set_so_values(e) {
    $('textarea[name="sale_note"]').val(e.additional_notes), $('#shipping_details').is(':visible') && $('#shipping_details').val(e.shipping_details), $('#shipping_address').val(e.shipping_address), $('#delivered_to').val(e.delivered_to), $('#shipping_charges').val(__number_f(e.shipping_charges)), $('#shipping_status').val(e.shipping_status), $('#shipping_custom_field_1').length && $('#shipping_custom_field_1').val(e.shipping_custom_field_1), $('#shipping_custom_field_2').length && $('#shipping_custom_field_2').val(e.shipping_custom_field_2), $('#shipping_custom_field_3').length && $('#shipping_custom_field_3').val(e.shipping_custom_field_3), $('#shipping_custom_field_4').length && $('#shipping_custom_field_4').val(e.shipping_custom_field_4), $('#shipping_custom_field_5').length && $('#shipping_custom_field_5').val(e.shipping_custom_field_5);
}

function get_contact_due(e) {
    $.ajax({
        method: 'get', url: /get-contact-due/ + e, dataType: 'text', success: function(e) {
            '' != e ? ($('.contact_due_text').find('span').text(e), $('.contact_due_text').removeClass('hide')) : ($('.contact_due_text').find('span').text(''), $('.contact_due_text').addClass('hide'));
        },
    });
}

function submitQuickContactForm(e) {
    var t = $(e).serialize();
    $.ajax({
        method: 'POST', url: $(e).attr('action'), dataType: 'json', data: t, beforeSend: function(t) {
            __disable_submit_button($(e).find('button[type="submit"]'));
        }, success: function(e) {
            if (1 == e.success) {
                var t = e.data.name;
                e.data.supplier_business_name && (t += e.data.supplier_business_name), $('select#customer_id').append($('<option>', {
                    value: e.data.id,
                    text: t,
                })), $('select#customer_id').val(e.data.id).trigger('change'), $('div.contact_modal').modal('hide'), update_shipping_address(e.data), toastr.success(e.msg);
            } else toastr.error(e.msg);
        },
    });
}

function set_search_fields() {
    if (0 == $('input[name="search_fields[]"]').length) return !1;
    var e = localStorage.getItem('pos_search_fields');
    null === e && (e = ['name', 'sku', 'lot']), $('input[name="search_fields[]"]').each((function() {
        e.indexOf($(this).val()) >= 0 ? $(this).iCheck('check') : $(this).iCheck('uncheck');
    }));
}

$(document).ready((function() {
    customer_set = !1;
    var $counter_sale_input = $('input[name="counter_sale"]');
    $counter_sale_input.on('ifChanged change', function() {
        try {
            localStorage.setItem('pos_counter_sale', $(this).is(':checked') ? '1' : '0');
        } catch (e) {
            // Continue normally when browser storage is unavailable.
        }
        pos_total_row();
    });
    if ($counter_sale_input.length) {
        try {
            var saved_counter_sale = localStorage.getItem('pos_counter_sale');
            if (saved_counter_sale !== null) {
                $counter_sale_input.iCheck(saved_counter_sale === '1' ? 'check' : 'uncheck');
                $counter_sale_input.prop('checked', saved_counter_sale === '1');
            }
        } catch (e) {
            // Keep the server-rendered checkbox state when browser storage is unavailable.
        }
    }
    
    $('form').on('keyup keypress', (function(e) {
        if (13 === (e.keyCode || e.which) && 'TEXTAREA' != e.target.tagName) return e.preventDefault(), !1;
    })), $('form#edit_pos_sell_form').length > 0 ? (pos_total_row(), pos_form_obj = $('form#edit_pos_sell_form')) : pos_form_obj = $('form#add_pos_sell_form'), ($('form#edit_pos_sell_form').length > 0 || $('form#add_pos_sell_form').length > 0) && initialize_printer(), $('select#select_location_id').change((function() {
        reset_pos_form();
        var e = $(this).find(':selected').data('default_price_group');
        if (e && $('#price_group option[value=\'' + e + '\']').length > 0 && ($('#price_group').val(e), $('#price_group').change()), $('#invoice_scheme_id').length) {
            if ($('input[name="is_direct_sale"]').length > 0) var t = $(this).find(':selected').data('default_sale_invoice_scheme_id'); else t = $(this).find(':selected').data('default_invoice_scheme_id');
            $('#invoice_scheme_id').val(t).change();
        }
        if ($('#invoice_layout_id').length) {
            let e = $(this).find(':selected').data('default_invoice_layout_id');
            $('#invoice_layout_id').val(e).change();
        }
        if ($('#default_price_group').length) {
            var a = e || 0;
            $('#default_price_group').val(a);
        }
        set_payment_type_dropdown(), $('#types_of_service_id').length && $('#types_of_service_id').val() && $('#types_of_service_id').change();
    })), $('select#customer_id').select2({
        ajax: {
            url: '/contacts/customers',
            dataType: 'json',
            delay: 250,
            data: function(e) {
                return { q: e.term, page: e.page };
            },
            processResults: function(e) {
                return { results: e };
            },
        }, templateResult: function(e) {
            var t = '';
            (e.supplier_business_name && (t += e.supplier_business_name + '<br>'), t += e.text + '<br>' + LANG.mobile + ': ' + e.mobile, void 0 !== e.total_rp) && (t += '<br><i class=\'fa fa-gift text-success\'></i> ' + (e.total_rp ? e.total_rp : 0));
            return t;
        }, minimumInputLength: 1, language: {
            inputTooShort: function(e) {
                return LANG.please_enter + e.minimum + LANG.or_more_characters;
            }, noResults: function() {
                var e = $('#customer_id').data('select2').dropdown.$search.val();
                return '<button type="button" data-name="' + e + '" class="btn btn-link add_new_customer"><i class="fa fa-plus-circle fa-lg" aria-hidden="true"></i>&nbsp; ' + __translate('add_name_as_new_customer', { name: e }) + '</button>';
            },
        }, escapeMarkup: function(e) {
            return e;
        },
    }), $('#customer_id').on('select2:select', (function(e) {
        var t = e.params.data;
        t.pay_term_number ? $('input#pay_term_number').val(t.pay_term_number) : $('input#pay_term_number').val(''), t.pay_term_type ? ($('#add_sell_form select[name="pay_term_type"]').val(t.pay_term_type), $('#edit_sell_form select[name="pay_term_type"]').val(t.pay_term_type)) : ($('#add_sell_form select[name="pay_term_type"]').val(''), $('#edit_sell_form select[name="pay_term_type"]').val('')), update_shipping_address(t);

        // New logic: Check is_export and set timbre_value to 0 if true
        if(t.is_export){
            // Store original timbre value if not already stored
            if(!$('#timbre_value').data('original-val')){
                $('#timbre_value').data('original-val', $('#timbre_value').val());
            }
            $('#timbre_value').val(0);
            $('#timbre_label').addClass('hide');
        } else {
            // Restore timbre value
            if($('#timbre_value').data('original-val')){
                $('#timbre_value').val($('#timbre_value').data('original-val'));
            }
            $('#timbre_label').removeClass('hide');
        }
        pos_total_row(); // Recalculate totals

        $('#advance_balance_text').text(__currency_trans_from_en(t.balance), !0);
        $('#advance_balance').val(t.balance), 'selling_price_group' == t.price_calculation_type && ($('#price_group').val(t.selling_price_group_id), $('#price_group').change()), $('.contact_due_text').length && get_contact_due(t.id);
    })), set_default_customer(), $('#search_product').length && ($('#search_product').autocomplete({
        delay: 1e3, source: function(e, t) {
            var a = '', n = [];
            $('.search_fields:checked').each((function(e) {
                n[e] = $(this).val();
            })), $('#price_group').length > 0 && (a = $('#price_group').val());
            $.getJSON('/products/list', {
                price_group: a,
                location_id: $('input#location_id').val(),
                term: e.term,
                not_for_selling: 0,
                search_fields: n,
            }, t);
        }, minLength: 2, response: function(e, t) {
            if (1 == t.content.length) {
                t.item = t.content[0];
                var a = !1;
                $('input#is_overselling_allowed').length && (a = !0);
                var n = !1;
                $('#sale_type').length && 'sales_order' == $('#sale_type').val() && (n = !0), (1 == t.item.enable_stock && t.item.qty_available > 0 || 0 == t.item.enable_stock || a || n) && ($(this).data('ui-autocomplete')._trigger('select', 'autocompleteselect', t), $(this).autocomplete('close'));
            } else 0 == t.content.length && (toastr.error(LANG.no_products_found), $('input#search_product').select());
        }, focus: function(e, t) {
            if (t.item.qty_available <= 0) return !1;
        }, select: function(e, t) {
            var a = $(this).val(), n = !1;
            $('input#is_overselling_allowed').length && (n = !0);
            var _ = !1;
            $('#sale_type').length && 'sales_order' == $('#sale_type').val() && (_ = !0);
            var i = !1;
            if ($('#status') && ('quotation' == $('#status').val() || 'draft' == $('#status').val())) i = !0;
            if (1 != t.item.enable_stock || t.item.qty_available > 0 || n || _ || i) {
                $(this).val(null);
                var o = t.item.purchase_line_id && a == t.item.lot_number ? t.item.purchase_line_id : null;
                pos_product_row(t.item.variation_id, o);
            } else alert(LANG.out_of_stock);
        },
    }).autocomplete('instance')._renderItem = function(e, t) {
        var a = !1;
        $('input#is_overselling_allowed').length && (a = !0);
        var n = !1;
        $('#sale_type').length && 'sales_order' == $('#sale_type').val() && (n = !0);
        var _ = !1;
        if ($('#status') && ('quotation' == $('#status').val() || 'draft' == $('#status').val())) _ = !0;
        if (1 == t.enable_stock && t.qty_available <= 0 && !a && !n && !_) {
            var i = '<li class="ui-state-disabled">' + t.name;
            'variable' == t.type && (i += '-' + t.variation);
            var o = t.selling_price;
            if(t.sell_price_exc_tax){ o = t.sell_price_exc_tax; }
            return t.variation_group_price && (o = t.variation_group_price), i += ' (' + t.sub_sku + ')<br> Price: ' + __currency_trans_from_en(o, !1, !1, __currency_precision, !0) + ' (Out of stock) </li>', $(i).appendTo(e);
        }
        i = '<div>' + t.name;
        'variable' == t.type && (i += '-' + t.variation);
        o = t.selling_price;
        if(t.sell_price_exc_tax){ o = t.sell_price_exc_tax; }
        return t.variation_group_price && (o = t.variation_group_price), i += ' (' + t.sub_sku + ')<br> Price: ' + __currency_trans_from_en(o, !1, !1, __currency_precision, !0), 1 == t.enable_stock && (i += ' - ' + __currency_trans_from_en(t.qty_available, !1, !1, __currency_precision, !0) + t.unit), i += '</div>', $('<li>').append(i).appendTo(e);
    }), $('table#pos_table tbody').on('change', 'input.pos_quantity', (function() {
        pos_form_validator && pos_form_validator.element($(this));
        var e = __read_number($(this)), t = $(this).parents('tr'),
            a = __read_number(t.find('input.pos_unit_price_inc_tax')), n = e * a;
        __write_number(t.find('input.pos_line_total'), n, !1), t.find('span.pos_line_total_text').text(__currency_trans_from_en(n, !0)), t.find('.modifier_qty_text').each((function() {
            $(this).text(__currency_trans_from_en(e, !1));
        })), t.find('.modifiers_quantity').each((function() {
            $(this).val(e);
        })), pos_total_row(), adjustComboQty(t);
    })), $('table#pos_table tbody').on('change', 'input.pos_unit_price', (function() {
        __read_number($(this));
        var e = $(this).parents('tr'), t = calculate_discounted_unit_price(e),
            a = e.find('select.tax_id').find(':selected').data('rate'), n = __read_number(e.find('input.pos_quantity')),
            _ = __add_percent(t, a), i = n * _;
        __write_number(e.find('input.pos_unit_price_inc_tax'), _), __write_number(e.find('input.pos_line_total'), i), e.find('span.pos_line_total_text').text(__currency_trans_from_en(i, !0)), pos_each_row(e), pos_total_row(), round_row_to_iraqi_dinnar(e);
    })), $('table#pos_table tbody').on('change', 'select.tax_id', (function() {
        var e = $(this).parents('tr'), t = e.find('select.tax_id').find(':selected').data('rate'),
            a = __read_number(e.find('input.pos_unit_price_inc_tax')),
            n = get_unit_price_from_discounted_unit_price(e, __get_principle(a, t));
        __write_number(e.find('input.pos_unit_price'), n), pos_each_row(e);
    })), $('table#pos_table tbody').on('change', 'input.pos_unit_price_inc_tax', (function() {
        var e = __read_number($(this));
        iraqi_selling_price_adjustment && (e = round_to_iraqi_dinnar(e), __write_number($(this), e));
        var t = $(this).parents('tr'), a = t.find('select.tax_id').find(':selected').data('rate'),
            n = __read_number(t.find('input.pos_quantity')) * e,
            _ = get_unit_price_from_discounted_unit_price(t, __get_principle(e, a));
        __write_number(t.find('input.pos_unit_price'), _), __write_number(t.find('input.pos_line_total'), n, !1), t.find('span.pos_line_total_text').text(__currency_trans_from_en(n, !0)), pos_each_row(t), pos_total_row();
    })), $('table#pos_table tbody').on('change', 'select.lot_number', (function() {
        var e = $(this).closest('tr').find('input.pos_quantity'), t = $(this).closest('tr'), a = 1, n = '',
            _ = t.find('select.sub_unit').length;
        if (_ > 0) {
            var i = t.find('select.sub_unit');
            a = parseFloat(i.find(':selected').data('multiplier')), n = i.find(':selected').data('unit_name');
        }
        var o = e.data('allow-overselling');
        if ($(this).val() && !o) {
            var r = $('option:selected', $(this)).data('qty_available'),
                s = $('option:selected', $(this)).data('msg-max');
            if (_ > 0) {
                r /= a;
                var l = __number_f(r, !1);
                s = __translate('lot_max_qty_error', { max_val: l, unit_name: n });
            }
            e.attr('data-rule-max-value', r), e.attr('data-msg-max-value', s), e.rules('add', {
                'max-value': r,
                messages: { 'max-value': s },
            });
        } else {
            var d = e.data('qty_available'), c = e.data('msg_max_default');
            if (_ > 0) {
                d /= a;
                l = __number_f(d, !1);
                c = __translate('pos_max_qty_error', { max_val: l, unit_name: n });
            }
            e.attr('data-rule-max-value', d), e.attr('data-msg-max-value', c), e.rules('add', {
                'max-value': d,
                messages: { 'max-value': c },
            });
        }
        e.trigger('change');
    })), $('table#pos_table tbody').on('change', 'select.row_discount_type, input.row_discount_amount', (function() {
        var e = $(this).parents('tr'), t = calculate_discounted_unit_price(e),
            a = e.find('select.tax_id').find(':selected').data('rate'), n = __read_number(e.find('input.pos_quantity')),
            _ = __add_percent(t, a), i = n * _;
        __write_number(e.find('input.pos_unit_price_inc_tax'), _), __write_number(e.find('input.pos_line_total'), i, !1), e.find('span.pos_line_total_text').text(__currency_trans_from_en(i, !0)), pos_each_row(e), pos_total_row(), round_row_to_iraqi_dinnar(e);
    })), $('table#pos_table tbody').on('click', 'i.pos_remove_row', (function() {
        $(this).parents('tr').remove(), pos_total_row();
    })), $('button#pos-cancel').click((function() {
        swal({ title: LANG.sure, icon: 'warning', buttons: !0, dangerMode: !0 }).then((e => {
            if (!e) return;
            if ($('form#edit_pos_sell_form').length > 0) {
                window.location = $('input#pos_redirect_url').val();
            } else {
                reset_pos_form();
            }
        }));
    })), $('button#pos-draft').click((function() {
        if ($('table#pos_table tbody').find('.product_row').length <= 0) return toastr.warning(LANG.no_products_added), !1;
        if (1 == isValidPosForm()) {
            var e = pos_form_obj.serialize();
            e += '&status=draft';
            var t = pos_form_obj.attr('action');
            disable_pos_form_actions(), $.ajax({
                method: 'POST',
                url: t,
                data: e,
                dataType: 'json',
                success: function(e) {
                    enable_pos_form_actions(), 1 == e.success ? (reset_pos_form(), toastr.success(e.msg)) : toastr.error(e.msg);
                },
            });
        }
    })), $('button#pos-quotation').click((function() {
        if ($('table#pos_table tbody').find('.product_row').length <= 0) return toastr.warning(LANG.no_products_added), !1;
        if (1 == isValidPosForm()) {
            var e = pos_form_obj.serialize();
            e += '&status=quotation';
            var t = pos_form_obj.attr('action');
            disable_pos_form_actions(), $.ajax({
                method: 'POST',
                url: t,
                data: e,
                dataType: 'json',
                success: function(e) {
                    enable_pos_form_actions(), 1 == e.success ? (reset_pos_form(), toastr.success(e.msg), e.receipt.is_enabled && pos_print(e.receipt)) : toastr.error(e.msg);
                },
            });
        }
    })), $('button#pos-finalize').click((function() {
        if ($('table#pos_table tbody').find('.product_row').length <= 0) return toastr.warning(LANG.no_products_added), !1;
        if ($('#reward_point_enabled').length) {
            var e = isValidatRewardPoint();
            if (!e.is_valid) return toastr.error(e.msg), !1;
        }
        $('#modal_payment').modal('show');
    })), $('#modal_payment').one('shown.bs.modal', (function() {
        $('#modal_payment').find('input').filter(':visible:first').focus().select(), 0 == $('form#edit_pos_sell_form').length && $(this).find('#method_0').change();
    })), $('button.pos-express-finalize').click((function() {
        if ($('table#pos_table tbody').find('.product_row').length <= 0) return toastr.warning(LANG.no_products_added), !1;
        if ($('#reward_point_enabled').length) {
            var e = isValidatRewardPoint();
            if (!e.is_valid) return toastr.error(e.msg), !1;
        }
        var t = $(this).data('pay_method');
        if ('credit_sale' == t) return $('#is_credit_sale').val(1), pos_form_obj.submit(), !0;
        $('#is_credit_sale').length && $('#is_credit_sale').val(0);
        var a = __read_number($('input#final_total_input')), n = __read_number($('input#total_paying_input'));
        if (a > n) {
            var _ = a - n, i = $('#payment_rows_div').find('.payment-amount').first(), o = __read_number(i);
            o += _, __write_number(i, o), i.trigger('change');
        }
        var r = $('#payment_rows_div').find('.payment_types_dropdown').first();
        r.val(t), r.change(), 'card' == t ? $('div#card_details_modal').modal('show') : 'suspend' == t ? $('div#confirmSuspendModal').modal('show') : pos_form_obj.submit();
    })), $('div#card_details_modal').on('shown.bs.modal', (function(e) {
        $('input#card_number').focus();
    })), $('div#confirmSuspendModal').on('shown.bs.modal', (function(e) {
        $(this).find('textarea').focus();
    })), $('button#pos-save-card').click((function() {
        $('input#card_transaction_number_0').val($('#card_transaction_number').val()), $('div#card_details_modal').modal('hide'), pos_form_obj.submit();
    })), $('button#pos-suspend').click((function() {
        $('input#is_suspend').val(1), $('div#confirmSuspendModal').modal('hide'), pos_form_obj.submit(), $('input#is_suspend').val(0);
    })), $('#modal_payment').find('.select2').each((function() {
        $(this).select2({ dropdownParent: $('#modal_payment') });
    })), $('button#add-payment-row').click((function() {
        var e = $('#payment_row_index').val(), t = $('input#location_id').val();
        $.ajax({
            method: 'POST',
            url: '/sells/pos/get_payment_row',
            data: { row_index: e, location_id: t },
            dataType: 'html',
            success: function(t) {
                if (t) {
                    // Calculate remaining balance from existing rows BEFORE appending the new one
                    var already_paying = 0;
                    $('#payment_rows_div').find('input.payment-amount').each(function() {
                        already_paying += __read_number($(this));
                    });
                    var n = __read_number($('input#final_total_input')) - already_paying;
                    if (n < 0) n = 0;

                    var a = $('#payment_rows_div').append(t);
                    $(a).find('input.payment-amount').focus(), $(a).find('input.payment-amount').last().val(__currency_trans_from_en(n, !1)).change().select(), __select2($(a).find('.select2')), $(a).find('.paid_on').datetimepicker({
                        format: moment_date_format,
                        ignoreReadonly: !0,
                    }), initDateTimePicker(a), $(a).find('#method_' + e).change(), $('#payment_row_index').val(parseInt(e) + 1);
                }
            },
        });
    })), $(document).on('click', '.remove_payment_row', (function() {
        swal({ title: LANG.sure, icon: 'warning', buttons: !0, dangerMode: !0 }).then((e => {
            e && ($(this).closest('.payment_row').remove(), calculate_balance_due());
        }));
    })), pos_form_validator = pos_form_obj.validate({
        submitHandler: function(e) {
            var t = !0;
            $('input#in_balance_due').val() >= .5 && (t = confirm(LANG.paid_amount_is_less_than_payable));
            var a = 0;
            if ($('#payment_rows_div').find('select.payment_types_dropdown').each((function() {
                'advance' == $(this).val() && a++;
            })), a > 1) return alert(LANG.advance_payment_cannot_be_more_than_once), !1;
            var n = !0;
            if ($('.pos_unit_price_inc_tax').each((function() {
                if (!$(this).is(':visible') && $(this).data('rule-min-value')) {
                    var e = __read_number($(this)),
                        t = $(this).closest('tr').find('.pos_line_total_text').closest('td');
                    e > $(this).data('rule-min-value') ? (n = !1, t.append('<label class="error">' + $(this).data('msg-min-value') + '</label>')) : t.find('label.error').remove();
                }
            })), !n) return !1;
            if (t) {
                disable_pos_form_actions();
                var _ = $(e).serialize();
                _ += '&status=final';
                var i = $(e).attr('action');
                $.ajax({
                    method: 'POST', url: i, data: _, dataType: 'json', success: function(e) {
                        1 == e.success ? (e.whatsapp_link && window.open(e.whatsapp_link), $('#modal_payment').modal('hide'), toastr.success(e.msg), reset_pos_form(), e.receipt.is_enabled && pos_print(e.receipt)) : toastr.error(e.msg), enable_pos_form_actions();
                    },
                });
            }
            return !1;
        },
    }), $(document).on('change', '.payment-amount', (function() {
        calculate_balance_due();
    })), $('button#posEditDiscountModalUpdate').click((function() {
        if (!$('#discount_amount_modal').valid()) return !1;
        if ($('div#posEditDiscountModal').modal('hide'), $('input#discount_type').val($('select#discount_type_modal').val()), __write_number($('input#discount_amount'), __read_number($('input#discount_amount_modal'))), $('#reward_point_enabled').length) {
            var e = isValidatRewardPoint();
            e.is_valid || (toastr.error(e.msg), $('#rp_redeemed_modal').val(0), $('#rp_redeemed_modal').change()), updateRedeemedAmount();
        }
        pos_total_row();
    })), $('button#posShippingModalUpdate').click((function() {
        $('div#posShippingModal').modal('hide'), $('input#shipping_details').val($('#shipping_details_modal').val()), $('input#shipping_address').val($('#shipping_address_modal').val()), $('input#shipping_status').val($('#shipping_status_modal').val()), $('input#delivered_to').val($('#delivered_to_modal').val()), $('input#delivery_person').val($('#delivery_person_modal').val()), __write_number($('input#shipping_charges'), __read_number($('input#shipping_charges_modal'))), pos_total_row();
    })), $('#posShippingModal').on('shown.bs.modal', (function() {
        $('#posShippingModal').find('#shipping_details_modal').filter(':visible:first').focus().select();
    })), $(document).on('shown.bs.modal', '.row_edit_product_price_model', (function() {
        $('.row_edit_product_price_model').find('input').filter(':visible:first').focus().select();
    })), $('button#posEditOrderTaxModalUpdate').click((function() {
        $('div#posEditOrderTaxModal').modal('hide');
        var e = $('select#order_tax_modal'), t = e.val(), a = e.find(':selected').data('rate');
        $('input#tax_rate_id').val(t), __write_number($('input#tax_calculation_amount'), a), pos_total_row();
    })), $(document).on('click', '.add_new_customer', (function() {
        $('#customer_id').select2('close');
        var e = $(this).data('name');
        $('.contact_modal').find('input#name').val(e), $('.contact_modal').find('select#contact_type').val('customer').closest('div.contact_type_div').addClass('hide'), $('.contact_modal').modal('show');
    })), $('form#quick_add_contact').submit((function(e) {
        e.preventDefault();
    })).validate({
        rules: {
            contact_id: {
                remote: {
                    url: '/contacts/check-contacts-id',
                    type: 'post',
                    data: {
                        contact_id: function() {
                            return $('#contact_id').val();
                        }, hidden_id: function() {
                            return $('#hidden_id').length ? $('#hidden_id').val() : '';
                        },
                    },
                },
            },
        }, messages: { contact_id: { remote: LANG.contact_id_already_exists } }, submitHandler: function(e) {
            $.ajax({
                method: 'POST',
                url: base_path + '/check-mobile',
                dataType: 'json',
                data: {
                    contact_id: function() {
                        return $('#hidden_id').val();
                    }, mobile_number: function() {
                        return $('#mobile').val();
                    },
                },
                beforeSend: function(t) {
                    __disable_submit_button($(e).find('button[type="submit"]'));
                },
                success: function(t) {
                    1 == t.is_mobile_exists ? swal({
                        title: LANG.sure,
                        text: t.msg,
                        icon: 'warning',
                        buttons: !0,
                        dangerMode: !0,
                    }).then((t => {
                        t ? submitQuickContactForm(e) : $('#mobile').select();
                    })) : submitQuickContactForm(e);
                },
            });
        },
    }), $('.contact_modal').on('hidden.bs.modal', (function() {
        $('form#quick_add_contact').find('button[type="submit"]').removeAttr('disabled'), $('form#quick_add_contact')[0].reset();
    })), $('select#discount_type, input#discount_amount, input#shipping_charges,         input#rp_redeemed_amount').change((function() {
        pos_total_row();
    })), $('select#tax_rate_id').change((function() {
        var e = $(this).find(':selected').data('rate');
        __write_number($('input#tax_calculation_amount'), e), pos_total_row();
    })), $('#transaction_date').datetimepicker({
        format: moment_date_format + ' ' + moment_time_format,
        ignoreReadonly: !0,
    }), $('.paid_on').datetimepicker({
        format: moment_date_format,
        ignoreReadonly: !0,
    }), sell_form = $('form#add_sell_form'), $('form#edit_sell_form').length && (sell_form = $('form#edit_sell_form'), pos_total_row()), sell_form_validator = sell_form.validate(), $('button#submit-sell, button#save-and-print').click((function(e) {
        if ($('table#pos_table tbody').find('.product_row').length <= 0) return toastr.warning(LANG.no_products_added), !1;
        var t = !0;
        if ($('.pos_unit_price_inc_tax').each((function() {
            if (!$(this).is(':visible') && $(this).data('rule-min-value')) {
                var e = __read_number($(this)), a = $(this).closest('tr').find('.pos_line_total_text').closest('td');
                e > $(this).data('rule-min-value') ? (t = !1, a.append('<label class="error">' + $(this).data('msg-min-value') + '</label>')) : a.find('label.error').remove();
            }
        })), !t) return !1;
        if ('save-and-print' == $(this).attr('id') ? $('#is_save_and_print').val(1) : $('#is_save_and_print').val(0), $('#reward_point_enabled').length) {
            var a = isValidatRewardPoint();
            if (!a.is_valid) return toastr.error(a.msg), !1;
        }
        if ($('.enable_cash_denomination_for_payment_methods').length) {
            var n = $('.enable_cash_denomination_for_payment_methods').closest('.payment_row'), _ = !0,
                i = n.find('.payment_types_dropdown').val();
            if (JSON.parse($('.enable_cash_denomination_for_payment_methods').val()).includes(i) && n.find('.is_strict').length && '1' === n.find('.is_strict').val()) __read_number(n.find('.payment-amount')) != n.find('input.denomination_total_amount').val() && (_ = !1);
            if (!_) return n.find('.cash_denomination_error').removeClass('hide'), toastr.error(n.find('.cash_denomination_error').text()), e.preventDefault(), !1;
            n.find('.cash_denomination_error').addClass('hide');
        }
        sell_form.valid() && (window.onbeforeunload = null, $(this).attr('disabled', !0), sell_form.submit());
    }));
    var e = null;
    $('#is_enabled_stock').length && (e = $('#is_enabled_stock').val());
    var t = null;
    $('#repair_model_id').length && (t = $('#repair_model_id').val()), get_product_suggestion_list(global_p_category_id, global_brand_id, $('input#location_id').val(), null, e, t), $('select#select_location_id').on('change', (function(e) {
        $('input#suggestion_page').val(1);
        var t = $('input#location_id').val();
        '' == t && null == t || get_product_suggestion_list(global_p_category_id, global_brand_id, $('input#location_id').val(), null), get_featured_products();
    })), $('.product_category').on('click', (function(e) {
        global_p_category_id = $(this).data('value'), $('input#suggestion_page').val(1);
        var t = $('input#location_id').val();
        '' == t && null == t || get_product_suggestion_list(global_p_category_id, global_brand_id, $('input#location_id').val(), null), get_featured_products(), $('.overlay-category').trigger('click');
    })), $('.main-category').on('click', (function() {
        if (global_p_category_id = $(this).data('value'), parent = $(this).data('parent'), 0 == parent) get_product_suggestion_list(global_p_category_id, global_brand_id, $('input#location_id').val(), null), get_featured_products(), $('.overlay-category').trigger('click'); else {
            var e = $(this).data('value');
            $('.main-category-div').hide(), $('.' + e).fadeIn(), $('.category_heading').text('Sub Category ' + $(this).data('name')), $('.category-back').fadeIn();
        }
    })), $('.category-back').on('click', (function() {
        $('.main-category-div').fadeIn(), $('.main-category-all').fadeIn(), $('.all-sub-category').hide(), $('.category-back').hide(), $('.category_heading').text('Category');
    })), $('.product_brand').on('click', (function(e) {
        global_brand_id = $(this).data('value'), $('input#suggestion_page').val(1);
        var t = $('input#location_id').val();
        '' == t && null == t || get_product_suggestion_list(global_p_category_id, global_brand_id, $('input#location_id').val(), null), get_featured_products(), $('.overlay-brand').trigger('click');
    })), $('.close-side-bar-category').on('click', (function() {
        $('.overlay-category').trigger('click');
    })), $('.close-side-bar-brand').on('click', (function() {
        $('.overlay-brand').trigger('click');
    })), $(document).on('click', 'div.product_box', (function() {
        '' == $('input#location_id').val() ? toastr.warning(LANG.select_location) : pos_product_row($(this).data('variation_id'));
    })), $(document).on('shown.bs.modal', '.row_description_modal', (function() {
        $(this).find('textarea').first().focus();
    })), $('#search_product').keydown((function(e) {
        9 == e.which && (e.preventDefault(), $('#pos_table tbody tr').length > 0 && $('#pos_table tbody tr:last').find('input.pos_quantity').focus().select());
    })), $('#pos_table').on('keypress', 'input.pos_quantity', (function(e) {
        13 == e.which && $('#search_product').focus();
    })), $('#exchange_rate').change((function() {
        var e = 1;
        $(this).val() && (e = __read_number($(this)));
        var t = __read_number($('input#final_total_input')) * e;
        $('span#total_payable').text(__currency_trans_from_en(t, !1));
    })), $('select#price_group').change((function() {
        $('input#hidden_price_group').val($(this).val());
    })), $(document).on('click', 'button.pos_add_quick_product', (function() {
        var e = $(this).data('href'), t = $(this).data('container');
        $.ajax({
            url: e + '?product_for=pos', dataType: 'html', success: function(e) {
                $(t).html(e).modal('show'), $('.os_exp_date').datepicker({
                    autoclose: !0,
                    format: 'dd-mm-yyyy',
                    clearBtn: !0,
                });
            },
        });
    })), $(document).on('change', 'form#quick_add_product_form input#single_dpp', (function() {
        var e = __read_number($(this));
        $('table#quick_product_opening_stock_table tbody tr').each((function() {
            var t = $(this).find('input.unit_price');
            __write_number(t, e), t.change();
        }));
    })), $(document).on('quickProductAdded', (function(e) {
        '' == $('input#location_id').val() ? toastr.warning(LANG.select_location) : pos_product_row(e.variation.id);
    })), $('div.view_modal').on('show.bs.modal', (function() {
        __currency_convert_recursively($(this));
    })), $('table#pos_table').on('change', 'select.sub_unit', (function() {
        var e = $(this).closest('tr'), t = e.find('input.hidden_base_unit_sell_price').val(),
            a = $(this).find(':selected'), n = parseFloat(a.data('multiplier')), _ = parseInt(a.data('allow_decimal'));
        e.find('input.base_unit_multiplier').val(n);
        var i = t * n, o = e.find('input.pos_unit_price');
        __write_number(o, i), o.change();
        var r = e.find('input.pos_quantity'), s = r.data('qty_available'), l = 'pos_max_qty_error';
        if (e.find('select.lot_number').length > 0) {
            var d = e.find('select.lot_number');
            d.val() && (s = d.find(':selected').data('qty_available'), l = 'lot_max_qty_error');
        }
        r.attr('data-decimal', _);
        var c = !0;
        if (_ && (c = !1), r.rules('add', { abs_digit: c }), s) {
            var u = parseFloat(s) / n, p = __number_f(u), m = a.data('unit_name'),
                f = __translate(l, { max_val: p, unit_name: m });
            r.attr('data-rule-max-value', u), r.attr('data-msg-max-value', f), r.rules('add', {
                'max-value': u,
                messages: { 'max-value': f },
            }), r.trigger('change');
        }
        adjustComboQty(e);
    })), window.onbeforeunload = function() {
        if (0 == $('form#edit_pos_sell_form').length) return $('table#pos_table tbody tr').length > 0 ? LANG.sure : null;
    }, $(window).resize((function() {
        var e = $(window).height();
        div_height = __calculate_amount('percentage', 63, e);
    })), $('#weighing_scale_modal').on('shown.bs.modal', (function(e) {
        onScan.attachTo(document, {
            suffixKeyCodes: [13], reactToPaste: !0, onScan: function(e, t) {
                console.log('Scanned: ' + t + 'x ' + e), $('input#weighing_scale_barcode').val(e), $('button#weighing_scale_submit').trigger('click');
            }, onScanError: function(e) {
                console.log(e);
            }, minLength: 2,
        }), $('input#weighing_scale_barcode').focus();
    })), $('#weighing_scale_modal').on('hide.bs.modal', (function(e) {
        onScan.detachFrom(document);
    })), $('button#weighing_scale_submit').click((function() {
        $('#price_group').length > 0 && $('#price_group').val(), $('#weighing_scale_barcode').val().length > 0 ? (pos_product_row(null, null, $('#weighing_scale_barcode').val()), $('#weighing_scale_modal').modal('hide'), $('input#weighing_scale_barcode').val('')) : $('input#weighing_scale_barcode').focus();
    })), $('#show_featured_products').click((function() {
        $('#featured_products_box').is(':visible') ? $('#featured_products_box').fadeOut() : $('#featured_products_box').fadeIn();
    })), validate_discount_field(), set_payment_type_dropdown(), $('#__is_mobile').length && $('.pos_form_totals').css('margin-bottom', $('.pos-form-actions').height() - 30), setInterval((function() {
        $('span.curr_datetime').length && $('span.curr_datetime').html(__current_datetime());
    }), 6e4), set_search_fields();
})), $('body').on('click', 'label', (function(e) {
    var t = $(this).attr('for');
    if (t && $('#' + t).hasClass('select2')) return $('#' + t).select2('open'), !1;
})), $('body').on('focus', 'select', (function(e) {
    var t = $(this).attr('id');
    if (t && $('#' + t).hasClass('select2')) return $('#' + t).select2('open'), !1;
})), $('table#pos_table tbody').on('change', 'input.pos_line_total', (function() {
    var e = __read_number($(this)), t = $(this).parents('tr'), a = t.find('input.pos_quantity'),
        n = __read_number(t.find('input.pos_unit_price_inc_tax'));
    __write_number(a, e / n), __write_number($(this), e, !1), sell_form_validator && sell_form_validator.element(a), pos_form_validator && pos_form_validator.element(a), t.find('span.pos_line_total_text').text(__currency_trans_from_en(e, !0)), pos_total_row();
})), $('div#product_list_body').on('scroll', (function() {
    if ($(this).scrollTop() + $(this).innerHeight() >= $(this)[0].scrollHeight) {
        var e = parseInt($('#suggestion_page').val());
        e += 1, $('#suggestion_page').val(e);
        var t = $('input#location_id').val(), a = global_p_category_id, n = global_brand_id, _ = null;
        $('#is_enabled_stock').length && (_ = $('#is_enabled_stock').val());
        var i = null;
        $('#repair_model_id').length && (i = $('#repair_model_id').val()), get_product_suggestion_list(a, n, t, null, _, i);
    }
})), $(document).on('ifChecked', '#is_recurring', (function() {
    $('#recurringInvoiceModal').modal('show');
})), $(document).on('shown.bs.modal', '#recurringInvoiceModal', (function() {
    $('input#recur_interval').focus();
})), $(document).on('click', '#select_all_service_staff', (function() {
    var e = $('#res_waiter_id').val();
    $('#pos_table tbody').find('select.order_line_service_staff').each((function() {
        $(this).val(e).change();
    }));
})), $(document).on('click', '.print-invoice-link', (function(e) {
    e.preventDefault(), $.ajax({
        url: $(this).attr('href') + '?check_location=true',
        dataType: 'json',
        success: function(e) {
            1 == e.success ? e.receipt.is_enabled && pos_print(e.receipt) : toastr.error(e.msg);
        },
    });
})), $(document).on('change', 'select#customer_id', (function() {
    var e = $('#default_customer_id').val();
    $(this).val() == e ? $('#rp_redeemed_modal').length && ($('#rp_redeemed_modal').val(''), $('#rp_redeemed_modal').change(), $('#rp_redeemed_modal').attr('disabled', !0), $('#available_rp').text(''), updateRedeemedAmount(), pos_total_row()) : ($('#rp_redeemed_modal').length && $('#rp_redeemed_modal').removeAttr('disabled'), getCustomerRewardPoints()), get_sales_orders();
})), $(document).on('change', '#rp_redeemed_modal', (function() {
    var e = $(this).val().trim(),
        t = (e = '' == e ? 0 : parseInt(e)) * parseFloat($(this).data('amount_per_unit_point'));
    $('#rp_redeemed_amount_text').text(__currency_trans_from_en(t, !0));
    var a = isValidatRewardPoint();
    a.is_valid || (toastr.error(a.msg), $('#rp_redeemed_modal').select());
})), $(document).on('change', '.direct_sell_rp_input', (function() {
    updateRedeemedAmount(), pos_total_row();
})), $(document).on('change', '#types_of_service_id', (function() {
    var e = $(this).val(), t = $('#location_id').val();
    e ? $.ajax({
        method: 'POST',
        url: '/sells/pos/get-types-of-service-details',
        data: { types_of_service_id: e, location_id: t },
        dataType: 'json',
        success: function(t) {
            var a = $('#types_of_service_price_group').val();
            t.price_group_id ? ($('#types_of_service_price_group').val(t.price_group_id), $('#price_group_text').removeClass('hide'), $('#price_group_text span').text(t.price_group_name)) : ($('#types_of_service_price_group').val(''), $('#price_group_text').addClass('hide'), $('#price_group_text span').text('')), $('#types_of_service_id').val(e), $('.types_of_service_modal').html(t.modal_html), a != t.price_group_id ? $('form#edit_pos_sell_form').length > 0 ? ($('table#pos_table tbody').html(''), pos_total_row()) : reset_pos_form() : pos_total_row(), $('.types_of_service_modal').modal('show');
        },
    }) : ($('.types_of_service_modal').html(''), $('#types_of_service_price_group').val(''), $('#price_group_text').addClass('hide'), $('#price_group_text span').text(''), $('#packing_charge_text').text(''), $('form#edit_pos_sell_form').length > 0 ? ($('table#pos_table tbody').html(''), pos_total_row()) : reset_pos_form());
})), $(document).on('change', 'input#packing_charge, #additional_expense_value_1, #additional_expense_value_2,         #additional_expense_value_3, #additional_expense_value_4', (function() {
    pos_total_row();
})), $(document).on('click', '.service_modal_btn', (function(e) {
    $('#types_of_service_id').val() && $('.types_of_service_modal').modal('show');
})), $(document).on('change', '.payment_types_dropdown', (function(e) {
    var t = $('select#select_location_id').length ? $('select#select_location_id').find(':selected').data('default_payment_accounts') : $('#location_id').data('default_payment_accounts'),
        a = $(this).val(), n = $(this).closest('.payment_row');
    if (a && 'advance' != a) {
        var _ = t && t[a] && t[a].account ? t[a].account : '', i = n.find('.payment_row_index').val(),
            o = n.find('select#account_' + i);
        o.length && t && (o.val(_), o.change());
    }
    amount_element = n.find('.payment-amount'), o = n.find('.account-dropdown'), 'advance' == a ? (max_value = $('#advance_balance').val(), msg = $('#advance_balance').data('error-msg'), amount_element.rules('add', {
        'max-value': max_value,
        messages: { 'max-value': msg },
    }), o && (o.prop('disabled', !0), o.closest('.form-group').addClass('hide'))) : (amount_element.rules('remove', 'max-value'), o && (o.prop('disabled', !1), o.closest('.form-group').removeClass('hide')));
})), $(document).on('show.bs.modal', '#recent_transactions_modal', (function() {
    get_recent_transactions('final', $('div#tab_final'));
})), $(document).on('shown.bs.tab', 'a[href="#tab_quotation"]', (function() {
    get_recent_transactions('quotation', $('div#tab_quotation'));
})), $(document).on('shown.bs.tab', 'a[href="#tab_draft"]', (function() {
    get_recent_transactions('draft', $('div#tab_draft'));
})), $(document).on('change', '#recur_interval_type', (function() {
    'months' == $(this).val() ? $('.subscription_repeat_on_div').removeClass('hide') : $('.subscription_repeat_on_div').addClass('hide');
})), $(document).on('change', '#discount_type_modal, #discount_type', (function() {
    validate_discount_field();
})), $('#sales_order_ids').on('select2:select', (function(e) {
    var t = e.params.data.id, a = $('input#product_row_count').val();
    $('input#location_id').val();
    $.ajax({
        method: 'GET',
        url: '/get-sales-order-lines',
        async: !1,
        data: { product_row: a, sales_order_id: t },
        dataType: 'json',
        success: function(e) {
            if (e.html) {
                var t = e.html;
                $(t).find('tr').each((function() {
                    $('table#pos_table tbody').append($(this)).find('input.pos_quantity');
                    var e = $('table#pos_table tbody').find('tr').last();
                    pos_each_row(e), a = parseInt(a) + 1;
                    var t = __read_number(e.find('input.pos_line_total'));
                    e.find('span.pos_line_total_text').text(t), __getUnitMultiplier(e) > 1 && e.find('select.sub_unit').trigger('change'), round_row_to_iraqi_dinnar(e), __currency_convert_recursively(e);
                })), set_so_values(e.sales_order), $('input#product_row_count').val(a), pos_total_row();
            } else toastr.error(e.msg), $('input#search_product').focus().select();
        },
    });
})), $('#sales_order_ids').on('select2:unselect', (function(e) {
    var t = e.params.data.id;
    $('table#pos_table tbody').find('tr').each((function() {
        void 0 !== $(this).data('so_id') && $(this).data('so_id') == t && ($(this).remove(), pos_total_row());
    }));
})), $(document).on('click', '#add_expense', (function() {
    $.ajax({
        url: '/expenses/create',
        data: { location_id: $('#select_location_id').val() },
        dataType: 'html',
        success: function(e) {
            $('#expense_modal').html(e), $('#expense_modal').modal('show');
        },
    });
})), $(document).on('shown.bs.modal', '#expense_modal', (function() {
    $('#expense_transaction_date').datetimepicker({
        format: moment_date_format + ' ' + moment_time_format,
        ignoreReadonly: !0,
    }), $('#expense_modal .paid_on').datetimepicker({
        format: moment_date_format + ' ' + moment_time_format,
        ignoreReadonly: !0,
    }), $(this).find('.select2').select2(), $('#add_expense_modal_form').validate();
})), $(document).on('hidden.bs.modal', '#expense_modal', (function() {
    $(this).html('');
})), $(document).on('submit', 'form#add_expense_modal_form', (function(e) {
    e.preventDefault();
    var t = $(this).serialize();
    $.ajax({
        method: 'POST', url: $(this).attr('action'), dataType: 'json', data: t, success: function(e) {
            1 == e.success ? ($('#expense_modal').modal('hide'), toastr.success(e.msg)) : toastr.error(e.msg);
        },
    });
})), $(document).on('click', '#send_for_sell_return', (function(e) {
    var t = $('#send_for_sell_return_invoice_no').val();
    t && $.ajax({
        method: 'get',
        url: /validate-invoice-to-return/ + encodeURI(t),
        dataType: 'json',
        success: function(e) {
            1 == e.success ? window.location = e.redirect_url : toastr.error(e.msg);
        },
    });
}))
function update_serial_no() {
    $('.product_row').each((function(e) {
        $(this).find('td:first').hasClass('serial_no') && $(this).find('td:first').text(e + 1);
    }));
}


// Receive Customer Payment from POS
$(document).on('click', '#pos-receive-customer-payment', function (e) {
    e.preventDefault();
    e.stopImmediatePropagation();
    var customer_id = $('select#customer_id').val();
    if (!customer_id) {
        return;
    }
    $.ajax({
        url: '/payments/pay-contact-due/' + customer_id + '?type=sell',
        dataType: 'html',
        success: function (result) {
            var $modal = $('#pos_pay_contact_due_modal');
            $modal.html(result);
            var $form = $modal.find('#pay_contact_due_form');

            // from_pos flag
            $form.append('<input type="hidden" name="from_pos" value="1">');

            __currency_convert_recursively($modal);
            $modal.find('.select2').select2();
            $modal.find('[name="paid_on"]').datetimepicker({
                format: moment_date_format + ' ' + moment_time_format,
                ignoreReadonly: true
            });
            $form.validate();

            // Remove any stacked handlers, then bind ours
            $form.off('submit').on('submit', function (ev) {
                ev.preventDefault();
                ev.stopImmediatePropagation();

                $.ajax({
                    method: 'POST',
                    url: $form.attr('action'),
                    data: $form.serialize(),   // plain urlencoded, no FormData
                    dataType: 'json',
                    success: function (res) {
                        if (res.success) {
                            $modal.modal('hide');
                            toastr.success(res.msg);
                            get_contact_due($('select#customer_id').val());
                            $('<iframe style="position:fixed;width:0;height:0;border:0">')
                                .attr('src', '/payments/print-single-payment/' + res.payment_id)
                                .on('load', function () { this.contentWindow.print(); })
                                .appendTo('body');
                        } else {
                            toastr.error(res.msg);
                        }
                    }
                });
            });

            $modal.modal('show');
        }
    });
});
$(document).on('submit', 'form#pay_contact_due_form', function(e){
    var is_valid = true;
    var payment_type = $('#pay_contact_due_form .payment_types_dropdown').val();
    var denomination_for_payment_types = JSON.parse($('#pay_contact_due_form .enable_cash_denomination_for_payment_methods').val());
    if (denomination_for_payment_types.includes(payment_type) && $('#pay_contact_due_form .is_strict').length && $('#pay_contact_due_form .is_strict').val() === '1' ) {
        var payment_amount = __read_number($('#pay_contact_due_form .payment_amount'));
        var total_denomination = $('#pay_contact_due_form').find('input.denomination_total_amount').val();
        if (payment_amount != total_denomination ) {
            is_valid = false;
        }
    }

    $('#pay_contact_due_form').find('button[type="submit"]')
        .attr('disabled', false);

    if (!is_valid) {
        $('#pay_contact_due_form').find('.cash_denomination_error').removeClass('hide');
        e.preventDefault();
        return false;
    } else {
        $('#pay_contact_due_form').find('.cash_denomination_error').addClass('hide');
    }

})
$(document).on('hidden.bs.modal', '#pos_pay_contact_due_modal', function() {
    $(this).html('');
});