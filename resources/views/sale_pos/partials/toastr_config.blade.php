<script type="text/javascript">
    // POS notifications should keep their normal timeout even when the pointer is over them.
    // Toastr defaults closeOnHover to true, which pauses the timeout while hovered.
    if (window.toastr) {
        toastr.options.closeOnHover = false;
    }
</script>
