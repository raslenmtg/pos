<script type="text/javascript">
	$(document).ready( function() {
		//Let Alt+key shortcuts work while an input (e.g. the product search box) has focus.
		//Plain keys and Shift+letter stay ignored there, so typing and barcode scanners are unaffected.
		if (typeof Mousetrap !== 'undefined' && Mousetrap.prototype && !Mousetrap.prototype.altStopCallbackPatched) {
			var originalStopCallback = Mousetrap.prototype.stopCallback;
			Mousetrap.prototype.stopCallback = function(e, element, combo) {
				if (e && e.altKey) {
					return false;
				}
				return originalStopCallback.apply(this, arguments);
			};
			Mousetrap.prototype.altStopCallbackPatched = true;
		}

		//shortcut for express checkout
		@if(!empty($shortcuts["pos"]["express_checkout"]) && ($pos_settings['disable_express_checkout'] == 0))
			Mousetrap.bind('{{$shortcuts["pos"]["express_checkout"]}}', function(e) {
				e.preventDefault();
				$('button.pos-express-finalize[data-pay_method="cash"]').trigger('click');
			});
		@endif

		//shortcut for cancel checkout
		@if(!empty($shortcuts["pos"]["cancel"]))
			Mousetrap.bind('{{$shortcuts["pos"]["cancel"]}}', function(e) {
				e.preventDefault();
				$('#pos-cancel').trigger('click');

				//The confirmation dialog (SweetAlert danger mode) focuses "Cancel" by default, so pressing
				//Enter would only dismiss it. Move focus to the confirm button so shortcut + Enter cancels the sale.
				var focus_tries = 0;
				var focus_confirm = setInterval(function() {
					var $confirm_btn = $('.swal-overlay--show-modal .swal-button--confirm');
					if ($confirm_btn.length) {
						$confirm_btn.focus();
					}
					if ($confirm_btn.length || ++focus_tries > 20) {
						clearInterval(focus_confirm);
					}
				}, 25);
			});
		@endif

		//shortcut for draft checkout
		@if(!empty($shortcuts["pos"]["draft"]) && ($pos_settings['disable_draft'] == 0))
			Mousetrap.bind('{{$shortcuts["pos"]["draft"]}}', function(e) {
				e.preventDefault();
				$('#pos-draft').trigger('click');
			});
		@endif

		//shortcut for draft pay & checkout
		@if(!empty($shortcuts["pos"]["pay_n_ckeckout"]) && ($pos_settings['disable_pay_checkout'] == 0))
			Mousetrap.bind('{{$shortcuts["pos"]["pay_n_ckeckout"]}}', function(e) {
				e.preventDefault();
				$('#pos-finalize').trigger('click');
			});
		@endif

		//shortcut for edit discount
		@if(!empty($shortcuts["pos"]["edit_discount"]) && ($pos_settings['disable_discount'] == 0))
			Mousetrap.bind('{{$shortcuts["pos"]["edit_discount"]}}', function(e) {
				e.preventDefault();
				$('#pos-edit-discount').trigger('click');
			});
		@endif

		//shortcut for edit tax
		@if(!empty($shortcuts["pos"]["edit_order_tax"]) && ($pos_settings['disable_order_tax'] == 0))
			Mousetrap.bind('{{$shortcuts["pos"]["edit_order_tax"]}}', function(e) {
				e.preventDefault();
				$('#pos-edit-tax').trigger('click');
			});
		@endif

		//shortcut for add payment row
		@if(!empty($shortcuts["pos"]["add_payment_row"]) && ($pos_settings['disable_pay_checkout'] == 0))
			var payment_modal = document.querySelector('#modal_payment');
			Mousetrap.bind('{{$shortcuts["pos"]["add_payment_row"]}}', function(e, combo) {
				if($('#modal_payment').is(':visible')){
					e.preventDefault();
					$('#add-payment-row').trigger('click');
				}
			});
		@endif

		//shortcut for add finalize payment
		@if(!empty($shortcuts["pos"]["finalize_payment"]) && ($pos_settings['disable_pay_checkout'] == 0))
			var payment_modal = document.querySelector('#modal_payment');
			Mousetrap(payment_modal).bind('{{$shortcuts["pos"]["finalize_payment"]}}', function(e, combo) {
				if($('#modal_payment').is(':visible')){
					e.preventDefault();
					$('#pos-save').trigger('click');
				}
			});
		@endif

		//Shortcuts to go recent product quantity
		@if(!empty($shortcuts["pos"]["recent_product_quantity"]))
			shortcut_length_prev = 0;
			shortcut_position_now = null;

			Mousetrap.bind('{{$shortcuts["pos"]["recent_product_quantity"]}}', function(e, combo) {
				//e is a plain object when fired through Mousetrap.trigger() below
				if (e && e.preventDefault) {
					e.preventDefault();
				}

				var length_now = $('table#pos_table tr').length;

				if(length_now != shortcut_length_prev){
					shortcut_length_prev = length_now;
					shortcut_position_now = length_now;
				} else {
					shortcut_position_now = shortcut_position_now - 1;
				}

				var last_qty_field = $('table#pos_table tr').eq(shortcut_position_now - 1).contents().find('input.pos_quantity');
				if(last_qty_field.length >=1){
					last_qty_field.focus().select();
				} else {
					shortcut_position_now = length_now + 1;
					Mousetrap.trigger('{{$shortcuts["pos"]["recent_product_quantity"]}}');
				}
			});

			//On focus of quantity field go back to search when stop typing
			var timeout = null;
			$('table#pos_table').on('focus', 'input.pos_quantity', function () {
			    var that = this;

			    $(this).on('keyup', function(e){

			    	if (timeout !== null) {
			        	clearTimeout(timeout);
			    	}

			    	var code = e.keyCode || e.which;
			    	if (code != '9') {
    					timeout = setTimeout(function () {
			        		$('input#search_product').focus().select();
			    		}, 5000);
    				}
			    });
			});
		@endif

		//shortcut to go to add new products
		@if(!empty($shortcuts["pos"]["add_new_product"]))
			Mousetrap.bind('{{$shortcuts["pos"]["add_new_product"]}}', function(e) {
				e.preventDefault();
				$('input#search_product').focus().select();
			});
		@endif

		//shortcut for weighing scale
		@if(!empty($shortcuts["pos"]["weighing_scale"]))
			Mousetrap.bind('{{$shortcuts["pos"]["weighing_scale"]}}', function(e) {
				e.preventDefault();
				$('button#weighing_scale_btn').trigger('click');
			});
		@endif
	});
</script>