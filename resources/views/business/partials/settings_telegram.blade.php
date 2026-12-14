@php
    $tg = $common_settings['telegram'] ?? [];
    $tg_linked = ! empty($tg['chat_id']);
    $tg_groups = collect(config('telegram_notifications.events'))->groupBy('group', true);
@endphp
{{-- Telegram notifications tab. No JavaScript: every field and button below belongs to the separate
     <form id="tg_form"> declared after the settings form (form="tg_form"), so "Update settings" is not affected. --}}
<div class="pos-tab-content">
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
                    @if ($tg_linked)
                        <span class="label label-success">Connecté{{ ! empty($tg['username']) ? ' (@'.$tg['username'].')' : '' }}</span>
                    @else
                        <span class="label label-default">Non connecté</span>
                    @endif
                </p>

                <p style="margin-bottom: 0;">
                    1. <a href="{{ route('telegram.go') }}" target="_blank" rel="noopener"><strong>Ouvrir Telegram</strong></a>
                    et appuyez sur <strong>Démarrer</strong> (lien valable {{ config('telegram_notifications.link_token_ttl_minutes') }} minutes).<br>
                    2. <a href="{{ route('telegram.check') }}"><strong>Vérifier la connexion</strong></a>
                </p>

                @if ($tg_linked)
                    <div style="margin-top: 12px;">
                        <button type="submit" form="tg_form" formaction="{{ route('telegram.test') }}" class="tw-dw-btn tw-dw-btn-outline">Envoyer un message test</button>
                        <button type="submit" form="tg_form" formaction="{{ route('telegram.disconnect') }}" class="tw-dw-btn tw-dw-btn-outline">Déconnecter</button>
                    </div>
                @endif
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
                    <div style="margin-bottom: 14px;">
                        <label style="font-weight: 600; cursor: pointer;">
                            <input type="checkbox" form="tg_form" name="events[{{ $tg_key }}][enabled]" value="1" {{ $tg_enabled ? 'checked' : '' }}>
                            {{ $tg_event['label'] }}
                        </label>
                        <p class="help-block" style="margin: 2px 0 0 18px;">{{ $tg_event['description'] }}</p>

                        @if (! empty($tg_event['threshold']))
                            <div style="margin: 6px 0 0 18px; max-width: 260px;">
                                <label class="control-label" style="font-weight: 400;">{{ $tg_event['threshold']['label'] }}</label>
                                <input type="number" min="0" step="any" class="form-control input-sm" form="tg_form"
                                       name="events[{{ $tg_key }}][threshold]"
                                       value="{{ $tg_saved['threshold'] ?? '' }}"
                                       placeholder="{{ $tg_event['threshold']['placeholder'] ?? '' }}">
                            </div>
                        @endif
                    </div>
                @endforeach
            @endforeach

            <div style="margin-top: 20px;">
                <button type="submit" form="tg_form" class="tw-dw-btn tw-dw-btn-error tw-text-white">Enregistrer les notifications</button>
                <span class="help-block" style="display: inline-block; margin-left: 10px;">Ce bouton enregistre uniquement cet onglet.</span>
            </div>
        </div>
    </div>
</div>
