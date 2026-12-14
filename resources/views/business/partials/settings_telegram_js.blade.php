<script type="text/javascript">
    $(document).ready(function () {
        var tgUrls = {
            link: "{{ route('telegram.link') }}",
            poll: "{{ route('telegram.poll') }}",
            disconnect: "{{ route('telegram.disconnect') }}",
            save: "{{ route('telegram.settings.save') }}",
            test: "{{ route('telegram.test') }}"
        };
        var tgToken = "{{ csrf_token() }}";
        var tgPoll = null;
        var tgLinkedAt = 0; // linked_at when the link was generated: a different value means a new connection

        function tgError(xhr) {
            if (xhr && xhr.status === 429) {
                toastr.error('Trop de tentatives. Réessayez dans une minute.');
            } else if (xhr && xhr.status === 403) {
                toastr.error("Vous n'avez pas l'autorisation d'effectuer cette action.");
            } else {
                toastr.error('Une erreur est survenue (' + (xhr && xhr.status ? xhr.status : 'pas de réponse') + '). Veuillez réessayer.');
            }
        }

        function tgSetLinked(linked, username) {
            if (linked) {
                $('#tg_status_connected')
                    .text('Connecté' + (username ? ' (@' + username + ')' : ''))
                    .removeClass('hide');
                $('#tg_status_disconnected').addClass('hide');
                $('#tg_test_btn, #tg_disconnect_btn').removeClass('hide');
                $('#tg_connect_label').text('Reconnecter Telegram');
            } else {
                $('#tg_status_connected').addClass('hide');
                $('#tg_status_disconnected').removeClass('hide');
                $('#tg_test_btn, #tg_disconnect_btn').addClass('hide');
                $('#tg_connect_label').text('Connecter Telegram');
            }
        }

        function tgStopPolling() {
            if (tgPoll) {
                clearInterval(tgPoll);
                tgPoll = null;
            }
        }

        // After the link was generated, check every 3 s (for 3 minutes) whether the user pressed Start.
        function tgStartPolling() {
            tgStopPolling();
            var tries = 0;
            tgPoll = setInterval(function () {
                tries++;
                if (tries > 60) {
                    tgStopPolling();
                    return;
                }
                $.ajax({ url: tgUrls.poll, type: 'POST', dataType: 'json', data: { _token: tgToken } }).done(function (r) {
                    if (r.success === false) {
                        tgStopPolling();
                        toastr.error('Telegram : ' + (r.msg || 'erreur'));
                    } else if (r.linked && r.linked_at !== tgLinkedAt) {
                        tgStopPolling();
                        tgSetLinked(true, r.username);
                        $('#tg_link_box').addClass('hide');
                        toastr.success('Telegram est connecté.');
                    }
                }).fail(function (xhr) {
                    tgStopPolling();
                    tgError(xhr);
                });
            }, 3000);
        }

        $('#tg_connect_btn').on('click', function () {
            var $btn = $(this);
            $btn.prop('disabled', true);

            $.ajax({ url: tgUrls.link, type: 'POST', dataType: 'json', data: { _token: tgToken } })
                .done(function (r) {
                    if (!r.success) {
                        toastr.error(r.msg || 'Impossible de générer le lien.');
                        return;
                    }
                    tgLinkedAt = r.linked_at;
                    $('#tg_link_open').attr('href', r.url);
                    $('#tg_link_text').text(r.url);
                    $('#tg_link_minutes').text(r.expires_in_minutes);
                    $('#tg_link_box').removeClass('hide');
                    tgStartPolling();
                })
                .fail(tgError)
                .always(function () { $btn.prop('disabled', false); });
        });

        $('#tg_disconnect_btn').on('click', function () {
            $.ajax({ url: tgUrls.disconnect, type: 'POST', dataType: 'json', data: { _token: tgToken } })
                .done(function (r) {
                    tgSetLinked(false);
                    toastr.success(r.msg);
                })
                .fail(tgError);
        });

        $('#tg_test_btn').on('click', function () {
            var $btn = $(this);
            $btn.prop('disabled', true);

            $.ajax({ url: tgUrls.test, type: 'POST', dataType: 'json', data: { _token: tgToken } })
                .done(function (r) {
                    r.success ? toastr.success(r.msg) : toastr.error(r.msg);
                })
                .fail(tgError)
                .always(function () { $btn.prop('disabled', false); });
        });

        $('#tg_save_btn').on('click', function () {
            var $btn = $(this);
            var events = {};

            $('#telegram_settings_tab .tg-event-enabled').each(function () {
                events[$(this).data('key')] = { enabled: $(this).is(':checked') ? 1 : 0 };
            });

            var missingThreshold = false;
            $('#telegram_settings_tab .tg-event-threshold').each(function () {
                var key = $(this).data('key');
                var value = $.trim($(this).val());
                events[key] = events[key] || {};
                events[key].threshold = value;
                if (events[key].enabled && value === '') {
                    missingThreshold = true;
                }
            });

            if (missingThreshold) {
                toastr.warning('Indiquez un seuil pour activer l\'alerte « Grosse vente ».');
                return;
            }

            $btn.prop('disabled', true);

            $.ajax({ url: tgUrls.save, type: 'POST', dataType: 'json', data: { _token: tgToken, events: events } })
                .done(function (r) {
                    r.success ? toastr.success(r.msg) : toastr.error(r.msg || 'Erreur.');
                })
                .fail(tgError)
                .always(function () { $btn.prop('disabled', false); });
        });
    });
</script>
