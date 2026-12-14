@php
    $tg = $common_settings['telegram'] ?? [];
    $tg_linked = ! empty($tg['chat_id']);
    $tg_groups = collect(config('telegram_notifications.events'))->groupBy('group', true);
@endphp
{{-- Telegram notifications tab. No <form> and no name="" attributes on purpose: this tab lives inside the
     business settings form and saves itself through AJAX (see settings_telegram_js). --}}
<div class="pos-tab-content" id="telegram_settings_tab">
    <div class="row">
        <div class="col-xs-12">
            <h4><i class="fab fa-telegram-plane"></i> Notifications Telegram</h4>
            <p class="text-muted">
                Recevez les alertes importantes de votre activité directement sur Telegram, sans vous connecter à Simplex Gestion.
                Un seul compte Telegram est connecté par entreprise.
            </p>
        </div>
    </div>

    <div class="row">
        <div class="col-sm-12">
            <div class="well well-sm" style="margin-bottom: 20px;">
                <p style="margin-bottom: 10px;">
                    <strong>Statut :</strong>
                    <span id="tg_status_connected" class="label label-success {{ ! $tg_linked ? 'hide' : '' }}">
                        Connecté{{ ! empty($tg['username']) ? ' (@'.$tg['username'].')' : '' }}
                    </span>
                    <span id="tg_status_disconnected" class="label label-default {{ $tg_linked ? 'hide' : '' }}">Non connecté</span>
                </p>

                <button type="button" class="tw-dw-btn tw-dw-btn-primary tw-text-white" id="tg_connect_btn">
                    <i class="fab fa-telegram-plane"></i>
                    <span id="tg_connect_label">{{ $tg_linked ? 'Reconnecter Telegram' : 'Connecter Telegram' }}</span>
                </button>
                <button type="button" class="tw-dw-btn tw-dw-btn-outline {{ ! $tg_linked ? 'hide' : '' }}" id="tg_test_btn">
                    Envoyer un message test
                </button>
                <button type="button" class="tw-dw-btn tw-dw-btn-outline {{ ! $tg_linked ? 'hide' : '' }}" id="tg_disconnect_btn">
                    Déconnecter
                </button>

                <p style="margin-top: 15px; margin-bottom: 0;">
                    <strong>Connexion simple :</strong>
                    1. <a href="{{ route('telegram.go') }}" target="_blank" rel="noopener"><strong>Ouvrir Telegram</strong></a>
                    et appuyez sur <strong>Démarrer</strong> &nbsp; 2. <a href="{{ route('telegram.check') }}"><strong>Vérifier la connexion</strong></a>
                </p>

                <div id="tg_link_box" class="hide" style="margin-top: 15px;">
                    <p style="margin-bottom: 8px;">
                        1. Ouvrez Telegram avec le bouton ci-dessous, 2. appuyez sur <strong>Démarrer</strong>.
                        Ce lien est valable <span id="tg_link_minutes">15</span> minutes.
                    </p>
                    <a href="#" target="_blank" rel="noopener" id="tg_link_open" class="tw-dw-btn tw-dw-btn-success tw-text-white">
                        <i class="fas fa-external-link-alt"></i> Ouvrir Telegram
                    </a>
                    <p class="help-block" style="margin-top: 8px; word-break: break-all;">
                        Sur ordinateur sans Telegram, copiez ce lien dans votre téléphone : <span id="tg_link_text"></span>
                    </p>
                </div>

            </div>
        </div>
    </div>

    <div class="row">
        <div class="col-sm-12">
            @foreach ($tg_groups as $tg_group => $tg_events)
                <h5 style="margin-top: 15px; border-bottom: 1px solid #ddd; padding-bottom: 6px;"><strong>{{ $tg_group }}</strong></h5>

                @foreach ($tg_events as $tg_key => $tg_event)
                    @php
                        $tg_saved = $tg['events'][$tg_key] ?? null;
                        $tg_enabled = $tg_saved !== null ? ! empty($tg_saved['enabled']) : ! empty($tg_event['default']);
                    @endphp
                    <div class="tg-event" style="margin-bottom: 14px;">
                        <label style="font-weight: 600; cursor: pointer;">
                            <input type="checkbox" class="tg-event-enabled" data-key="{{ $tg_key }}" {{ $tg_enabled ? 'checked' : '' }}>
                            {{ $tg_event['label'] }}
                        </label>
                        <p class="help-block" style="margin: 2px 0 0 18px;">{{ $tg_event['description'] }}</p>

                        @if (! empty($tg_event['threshold']))
                            <div style="margin: 6px 0 0 18px; max-width: 260px;">
                                <label class="control-label" style="font-weight: 400;">{{ $tg_event['threshold']['label'] }}</label>
                                <input type="number" min="0" step="any" class="form-control input-sm tg-event-threshold"
                                       data-key="{{ $tg_key }}"
                                       value="{{ $tg_saved['threshold'] ?? '' }}"
                                       placeholder="{{ $tg_event['threshold']['placeholder'] ?? '' }}">
                            </div>
                        @endif
                    </div>
                @endforeach
            @endforeach

            <div style="margin-top: 20px;">
                <button type="button" class="tw-dw-btn tw-dw-btn-error tw-text-white" id="tg_save_btn">
                    Enregistrer les notifications
                </button>
                <span class="help-block" style="display: inline-block; margin-left: 10px;">
                    Ce bouton enregistre uniquement cet onglet.
                </span>
            </div>
        </div>
    </div>
</div>
