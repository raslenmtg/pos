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

		//Shortcuts to go recent product quantity
		@if(!empty($shortcuts["pos"]["recent_product_quantity"]))
			shortcut_length_prev = 0;
			shortcut_position_now = null;

			Mousetrap.bind('{{$shortcuts["pos"]["recent_product_quantity"]}}', function(e, combo) {
				//e is a plain object when fired through Mousetrap.trigger() below
				if (e && e.preventDefault) {
					e.preventDefault();
				}

				var length_now = $('table#purchase_entry_table tr').length;

				if(length_now != shortcut_length_prev){
					shortcut_length_prev = length_now;
					shortcut_position_now = length_now;
				} else {
					shortcut_position_now = shortcut_position_now - 1;
				}

				var last_qty_field = $('table#purchase_entry_table tr').eq(shortcut_position_now - 1).contents().find('input.purchase_quantity');
				if(last_qty_field.length >=1){
					last_qty_field.focus().select();
				} else {
					shortcut_position_now = length_now + 1;
					Mousetrap.trigger('{{$shortcuts["pos"]["recent_product_quantity"]}}');
				}
			});

			//On focus of quantity field go back to search when stop typing
			// var timeout = null;
			// $('table#purchase_entry_table').on('focus', 'input.purchase_quantity', function () {
			//     var that = this;

			//     $(this).on('keyup', function(e){

			//     	if (timeout !== null) {
			//         	clearTimeout(timeout);
			//     	}

			//     	var code = e.keyCode || e.which;
			//     	if (code != '9') {
   //  					timeout = setTimeout(function () {
			//         		$('input#search_product').focus().select();
			//     		}, 5000);
   //  				}
			//     });
			// });
		@endif

		//shortcut to go to add new products
		@if(!empty($shortcuts["pos"]["add_new_product"]))
			Mousetrap.bind('{{$shortcuts["pos"]["add_new_product"]}}', function(e) {
				e.preventDefault();
				$('input#search_product').focus().select();
			});
		@endif
	});
</script>