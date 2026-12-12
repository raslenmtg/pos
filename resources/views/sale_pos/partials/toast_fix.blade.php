<style type="text/css">
	/* POS screen: notifications are only informative, they must never swallow the click meant for the product grid or the cart under them */
	#toast-container > div.toast {
		pointer-events: none;
	}
</style>
<script type="text/javascript">
	$(document).ready( function() {
		//By default toastr pauses a notification's timer while the mouse is over it. On the POS the mouse usually rests
		//on the product grid, exactly where notifications appear, so those notifications never went away.
		toastr.options.closeOnHover = false;

		//Safety net: whatever keeps a notification alive, remove it once it is clearly overdue.
		//A normal notification lives timeOut (3 s) + fade out (1 s) = about 4 s.
		var toast_max_age = 6000;
		setInterval(function() {
			var now = Date.now();
			$('#toast-container > .toast').each(function() {
				var $toast = $(this);
				var first_seen = $toast.data('first_seen');
				if (!first_seen) {
					$toast.data('first_seen', now);
				} else if (now - first_seen > toast_max_age) {
					//hide first: toastr only removes a notification that is no longer visible, and removing it
					//through toastr also resets its "same message as the last one" check
					$toast.stop(true, true).hide();
					toastr.remove($toast);
				}
			});
		}, 500);
	});
</script>
