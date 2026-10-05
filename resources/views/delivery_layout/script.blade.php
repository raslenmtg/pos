
<script type="text/javascript">
    // the BL and BR forms are on the same page: every toggle works on its own form only
    function deliveryLayoutToggle($form) {
        if ($form.find('input[name="show_letter_head"]').is(':checked')) {
            $form.find('.hide-for-letterhead').addClass('hide');
            $form.find('.letter_head_input').removeClass('hide');
        } else {
            $form.find('.hide-for-letterhead').removeClass('hide');
            $form.find('.letter_head_input').addClass('hide');
        }

        // discount / total in words / payments only make sense when prices are shown
        if ($form.find('input[name="show_prices"]').is(':checked')) {
            $form.find('.price-dependent').removeClass('hide');
        } else {
            $form.find('.price-dependent').addClass('hide');
        }
    }

    $(document).ready(function () {
        $('.delivery-layout-form').each(function () { deliveryLayoutToggle($(this)); });

        // reopen the tab that was just saved (the controller redirects to ...#tab_3 / #tab_4)
        if (window.location.hash) {
            $('.nav-tabs a[href="' + window.location.hash + '"]').tab('show');
        }
    });

    $(document).on('ifChanged',
        '.delivery-layout-form input[name="show_letter_head"], .delivery-layout-form input[name="show_prices"]',
        function () { deliveryLayoutToggle($(this).closest('.delivery-layout-form')); });
</script>