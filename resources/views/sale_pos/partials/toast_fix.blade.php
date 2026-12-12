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

		//Safety net: whatever keeps a notification alive (error ones included), remove it once it is clearly overdue.
		//A normal notification lives timeOut (3 s) + fade out (1 s) = about 4 s.
		var toast_max_age = 5000;
		setInterval(function() {
			var now = Date.now();
			$('#toast-container > .toast').each(function() {
				var $toast = $(this);
				var first_seen = $toast.data('first_seen');
				if (!first_seen) {
					$toast.data('first_seen', now);
				} else if (now - first_seen > toast_max_age) {
					//Tell the console why it had to be removed (F12 > Console), so the real cause can be found
					if (window.console && console.warn) {
						console.warn('[POS] notification stayed on screen too long and was removed', {
							type: ($toast.attr('class') || '').replace('toast ', ''),
							text: $toast.find('.toast-message').text(),
							age_ms: now - first_seen,
							mouse_over_it: $toast.is(':hover'),
							animation_queue: $toast.queue('fx').length,
							page_hidden: document.hidden
						});
					}

					//hide first: toastr only removes a notification that is no longer visible, and removing it
					//through toastr also resets its "same message as the last one" check
					$toast.stop(true, true).hide();
					toastr.remove($toast);
				}
			});
		}, 500);
	});
</script>
