@extends('layouts.app')

@section('title', 'Personnaliser la boutique')

@php
    // After a failed validation, show what was typed; otherwise the saved value
    $val = fn ($key) => old($key, $settings[$key]);
    $chk = fn ($key) => $errors->any() ? (bool) old($key) : (bool) $settings[$key];

    $presets = [
        ['Bleu',   '#1a73e8', '#0d47a1'],
        ['Vert',   '#16a34a', '#14532d'],
        ['Rouge',  '#dc2626', '#7f1d1d'],
        ['Orange', '#ea580c', '#7c2d12'],
        ['Violet', '#7c3aed', '#4c1d95'],
        ['Ardoise', '#374151', '#111827'],
    ];
@endphp

@section('css')
<style>
    .cz-sticky { position: sticky; top: 60px; }
    .cz-preset { display: inline-block; width: 34px; height: 34px; border-radius: 50%; border: 2px solid #fff; box-shadow: 0 0 0 1px #c8d0da; margin: 0 6px 6px 0; cursor: pointer; padding: 0; }
    .cz-preset:hover { box-shadow: 0 0 0 2px #3c8dbc; }

    /* Mini preview — driven by CSS variables set from the form */
    .cz-preview { --pv-primary:#1a73e8; --pv-secondary:#0d47a1; --pv-dark:#2d3a4b; --pv-bg:#f5f6fa; --pv-on-primary:#fff; --pv-footer:#fff; --pv-radius:8px;
                  border: 1px solid #d2d6de; border-radius: 6px; overflow: hidden; background: var(--pv-bg); font-size: 11px; }
    .cz-preview .pv-announce { background: var(--pv-dark); color: var(--pv-footer); text-align: center; padding: 4px 6px; }
    .cz-preview .pv-nav { background: #fff; padding: 8px 10px; display: flex; justify-content: space-between; align-items: center; border-bottom: 1px solid #e8eaf0; }
    .cz-preview .pv-brand { font-weight: 700; font-size: 13px; color: var(--pv-dark); }
    .cz-preview .pv-search { flex: 1; margin: 0 10px; height: 18px; border: 1px solid #d2d6de; border-radius: 10px; background: #fafbfc; }
    .cz-preview .pv-cart { border: 1px solid #d2d6de; border-radius: 4px; padding: 2px 6px; background: #fff; }
    .cz-preview .pv-hero { padding: 16px 10px; color: var(--pv-on-primary); background: linear-gradient(135deg, var(--pv-primary) 0%, var(--pv-secondary) 100%); background-size: cover; background-position: center; }
    .cz-preview .pv-hero-title { font-size: 15px; font-weight: 700; }
    .cz-preview .pv-hero-sub { opacity: .85; margin-top: 2px; }
    .cz-preview .pv-grid { display: flex; flex-wrap: wrap; gap: 6px; padding: 10px; }
    .cz-preview .pv-card { flex: 0 0 calc(25% - 6px); background: #fff; border-radius: 6px; overflow: hidden; box-shadow: 0 1px 4px rgba(0,0,0,.12); }
    .cz-preview.pv-card-border .pv-card { box-shadow: none; border: 1px solid #e3e6ee; }
    .cz-preview.pv-card-flat .pv-card { box-shadow: none; }
    .cz-preview .pv-img { height: 34px; background: #e9ecf1; }
    .cz-preview .pv-body { padding: 5px; }
    .cz-preview .pv-price { color: var(--pv-primary); font-weight: 700; }
    .cz-preview .pv-btn { display: block; margin-top: 4px; text-align: center; padding: 2px 0; background: var(--pv-primary); color: var(--pv-on-primary); border-radius: var(--pv-radius); }
    .cz-preview .pv-footer { background: var(--pv-dark); color: var(--pv-footer); padding: 8px 10px; }
    .cz-preview .pv-cats { background: #fff; border-bottom: 1px solid #e8eaf0; display: flex; justify-content: center; gap: 12px; padding: 5px 6px; color: var(--pv-dark); font-weight: 600; }
    .cz-preview .pv-carousel { margin: 8px 10px 0; height: 40px; border-radius: 6px; background: #d9dee6; display: flex; align-items: center; justify-content: center; color: #7b8794; }
    .cz-preview .pv-tiles { display: flex; gap: 6px; padding: 6px 10px 8px; }
    .cz-preview .pv-tiles span { flex: 1; height: 26px; border-radius: 5px; background: #e3e7ee; }
    .cz-preview .pv-brands { display: flex; flex-wrap: wrap; gap: 5px; padding: 8px 10px 0; }
    .cz-preview .pv-brands span { padding: 1px 8px; border-radius: 99px; border: 1px solid #dfe3ea; background: #fff; }
</style>
@endsection

@section('content')
<section class="content-header">
    <h1>Personnaliser la boutique
        <small>Adaptez l'apparence de votre boutique en ligne, sans toucher au code</small>
    </h1>
</section>

<section class="content">
    @if($errors->any())
        <div class="alert alert-danger">
            <strong>Certains réglages n'ont pas pu être enregistrés :</strong>
            <ul style="margin:6px 0 0;padding-left:18px;">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    @if(!$store_url)
        <div class="alert alert-warning">
            <i class="fa fa-exclamation-triangle"></i>
            Votre boutique n'a pas encore de sous-domaine : elle n'est pas accessible aux clients.
            Définissez-le dans
            <a href="{{ action([\App\Http\Controllers\BusinessController::class, 'getBusinessSettings']) }}">Paramètres de l'entreprise</a>.
        </div>
    @endif

    <form method="POST" action="{{ route('ecom.customizer.update') }}" enctype="multipart/form-data" id="customizer_form">
        @csrf
        <div class="row">
            {{-- ===================== Settings ===================== --}}
            <div class="col-md-8">
                <div class="nav-tabs-custom">
                    <ul class="nav nav-tabs">
                        <li class="active"><a href="#cz_look" data-toggle="tab"><i class="fa fa-paint-brush"></i> Apparence</a></li>
                        <li><a href="#cz_banner" data-toggle="tab"><i class="fa fa-image"></i> Bannière</a></li>
                        <li><a href="#cz_catalog" data-toggle="tab"><i class="fa fa-th"></i> Catalogue</a></li>
                        <li><a href="#cz_footer" data-toggle="tab"><i class="fa fa-share-alt"></i> Pied de page</a></li>
                        <li><a href="#cz_checkout" data-toggle="tab"><i class="fa fa-shopping-cart"></i> Commande</a></li>
                        <li><a href="#cz_seo" data-toggle="tab"><i class="fa fa-search"></i> Référencement</a></li>
                    </ul>
                    <div class="tab-content">

                        {{-- Apparence --}}
                        <div class="tab-pane active" id="cz_look">
                            <div class="form-group">
                                <label>Thèmes prêts à l'emploi</label><br>
                                @foreach($presets as $preset)
                                    <button type="button" class="cz-preset" title="{{ $preset[0] }}"
                                            data-primary="{{ $preset[1] }}" data-secondary="{{ $preset[2] }}"
                                            style="background: linear-gradient(135deg, {{ $preset[1] }} 50%, {{ $preset[2] }} 50%);"></button>
                                @endforeach
                            </div>
                            <div class="row">
                                <div class="col-sm-6 col-md-3">
                                    <div class="form-group">
                                        <label for="primary_color">Couleur principale</label>
                                        <input type="color" id="primary_color" name="primary_color" value="{{ $val('primary_color') }}" class="form-control" style="height:38px;padding:3px;">
                                        <p class="help-block">Boutons, prix, liens.</p>
                                    </div>
                                </div>
                                <div class="col-sm-6 col-md-3">
                                    <div class="form-group">
                                        <label for="secondary_color">Couleur secondaire</label>
                                        <input type="color" id="secondary_color" name="secondary_color" value="{{ $val('secondary_color') }}" class="form-control" style="height:38px;padding:3px;">
                                        <p class="help-block">Fin du dégradé de la bannière.</p>
                                    </div>
                                </div>
                                <div class="col-sm-6 col-md-3">
                                    <div class="form-group">
                                        <label for="dark_color">Couleur foncée</label>
                                        <input type="color" id="dark_color" name="dark_color" value="{{ $val('dark_color') }}" class="form-control" style="height:38px;padding:3px;">
                                        <p class="help-block">Nom de la boutique, pied de page.</p>
                                    </div>
                                </div>
                                <div class="col-sm-6 col-md-3">
                                    <div class="form-group">
                                        <label for="background_color">Couleur de fond</label>
                                        <input type="color" id="background_color" name="background_color" value="{{ $val('background_color') }}" class="form-control" style="height:38px;padding:3px;">
                                        <p class="help-block">Fond des pages.</p>
                                    </div>
                                </div>
                            </div>
                            <div class="row">
                                <div class="col-sm-4">
                                    <div class="form-group">
                                        <label for="font">Police</label>
                                        <select name="font" id="font" class="form-control">
                                            @foreach($fonts as $key => $font)
                                                <option value="{{ $key }}" @selected($val('font') === $key)>{{ $font['label'] }}</option>
                                            @endforeach
                                        </select>
                                        <p class="help-block">S'applique à la boutique (non visible dans l'aperçu).</p>
                                    </div>
                                </div>
                                <div class="col-sm-4">
                                    <div class="form-group">
                                        <label for="button_style">Style des boutons</label>
                                        <select name="button_style" id="button_style" class="form-control">
                                            @foreach($button_styles as $key => $style)
                                                <option value="{{ $key }}" @selected($val('button_style') === $key)>{{ $style['label'] }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                </div>
                                <div class="col-sm-4">
                                    <div class="form-group">
                                        <label for="card_style">Cartes produit</label>
                                        <select name="card_style" id="card_style" class="form-control">
                                            @foreach($card_styles as $key => $label)
                                                <option value="{{ $key }}" @selected($val('card_style') === $key)>{{ $label }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                </div>
                            </div>
                            <p class="text-muted"><i class="fa fa-info-circle"></i>
                                Choisissez une couleur foncée pour le texte et le pied de page, et une couleur claire pour le fond : la lisibilité du texte sur les boutons est ajustée automatiquement.</p>
                        </div>

                        {{-- Bannière --}}
                        <div class="tab-pane" id="cz_banner">
                            <div class="alert alert-info" style="margin-bottom:16px;">
                                <i class="fa fa-info-circle"></i>
                                Le <strong>grand carrousel</strong> et les <strong>images d'offres</strong> (cliquables vers un produit) se gèrent dans
                                <a href="{{ route('ecom.customizer.banners.index') }}"><strong>Images &amp; offres</strong></a>.
                                Cette bannière de présentation s'affiche juste en dessous.
                            </div>
                            <div class="checkbox">
                                <label><input type="checkbox" name="show_hero" id="show_hero" value="1" @checked($chk('show_hero'))> Afficher la bannière de présentation (sous le carrousel et les offres)</label>
                            </div>
                            <div class="form-group">
                                <label for="hero_title">Titre de la bannière</label>
                                <input type="text" name="hero_title" id="hero_title" class="form-control" maxlength="80" value="{{ $val('hero_title') }}" placeholder="{{ $business->name }}">
                                <p class="help-block">Laissez vide pour afficher le nom de votre entreprise.</p>
                            </div>
                            <div class="form-group">
                                <label for="hero_subtitle">Sous-titre</label>
                                <input type="text" name="hero_subtitle" id="hero_subtitle" class="form-control" maxlength="160" value="{{ $val('hero_subtitle') }}">
                            </div>
                            <div class="form-group">
                                <label for="hero_image">Image de fond de la bannière</label>
                                <input type="file" name="hero_image" id="hero_image" accept="image/png,image/jpeg,image/webp">
                                <p class="help-block">JPG, PNG ou WebP — 2 Mo maximum. Format large recommandé (1600 × 500 px). Un voile aux couleurs de la boutique garde le texte lisible.</p>
                                @if($hero_url)
                                    <div class="checkbox">
                                        <label><input type="checkbox" name="remove_hero_image" id="remove_hero_image" value="1"> Supprimer l'image actuelle</label>
                                    </div>
                                    <img src="{{ $hero_url }}" alt="" style="max-width:260px;max-height:90px;border-radius:4px;border:1px solid #d2d6de;">
                                @endif
                            </div>
                            <hr>
                            <div class="checkbox">
                                <label><input type="checkbox" name="announcement_enabled" id="announcement_enabled" value="1" @checked($chk('announcement_enabled'))> Afficher un bandeau d'annonce tout en haut</label>
                            </div>
                            <div class="form-group">
                                <label for="announcement_text">Texte du bandeau</label>
                                <input type="text" name="announcement_text" id="announcement_text" class="form-control" maxlength="160" value="{{ $val('announcement_text') }}" placeholder="Ex. Livraison offerte dès 100 DT">
                            </div>
                        </div>

                        {{-- Catalogue --}}
                        <div class="tab-pane" id="cz_catalog">
                            <div class="form-group">
                                <label>Produits par ligne (ordinateur)</label><br>
                                @foreach($per_row_options as $n)
                                    <label class="radio-inline">
                                        <input type="radio" name="products_per_row" value="{{ $n }}" @checked((int) $val('products_per_row') === $n)> {{ $n }}
                                    </label>
                                @endforeach
                            </div>
                            <div class="checkbox">
                                <label><input type="checkbox" name="show_search" id="show_search" value="1" @checked($chk('show_search'))> Afficher la barre de recherche</label>
                            </div>
                            <div class="checkbox">
                                <label><input type="checkbox" name="show_add_to_cart" id="show_add_to_cart" value="1" @checked($chk('show_add_to_cart'))> Afficher le bouton « Ajouter » sur chaque produit</label>
                                <p class="help-block">Désactivé, le client ouvre d'abord la fiche du produit.</p>
                            </div>
                            <div class="checkbox">
                                <label><input type="checkbox" name="show_logo_nav" id="show_logo_nav" value="1" @checked($chk('show_logo_nav'))> Afficher le logo à côté du nom, dans le menu</label>
                                <p class="help-block">Le logo est celui défini dans les paramètres de l'entreprise.</p>
                            </div>
                            <hr>
                            <div class="checkbox">
                                <label><input type="checkbox" name="show_categories" id="show_categories" value="1" @checked($chk('show_categories'))> Afficher le menu des catégories sous l'en-tête</label>
                                <p class="help-block">Un clic sur une catégorie ouvre ses sous-catégories. Seules les catégories qui contiennent des produits en vente en ligne apparaissent.</p>
                            </div>
                            <div class="checkbox">
                                <label><input type="checkbox" name="show_brands" id="show_brands" value="1" @checked($chk('show_brands'))> Afficher le filtre par marque au-dessus des produits</label>
                                <p class="help-block">Les marques sont celles de vos produits. La marque s'affiche aussi sur chaque produit.</p>
                            </div>
                            <div class="form-group" style="max-width:280px;">
                                <label for="carousel_interval">Défilement du carrousel</label>
                                <select name="carousel_interval" id="carousel_interval" class="form-control">
                                    @foreach($carousel_intervals as $seconds => $label)
                                        <option value="{{ $seconds }}" @selected((int) $val('carousel_interval') === $seconds)>{{ $label }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>

                        {{-- Pied de page --}}
                        <div class="tab-pane" id="cz_footer">
                            <div class="form-group">
                                <label for="about_text">Texte de présentation</label>
                                <textarea name="about_text" id="about_text" class="form-control" rows="3" maxlength="400">{{ $val('about_text') }}</textarea>
                            </div>
                            <div class="checkbox">
                                <label><input type="checkbox" name="show_contact" id="show_contact" value="1" @checked($chk('show_contact'))> Afficher l'adresse et les coordonnées du magasin</label>
                            </div>
                            <hr>
                            <div class="form-group">
                                <label for="facebook_url"><i class="fa fa-facebook"></i> Lien Facebook</label>
                                <input type="url" name="facebook_url" id="facebook_url" class="form-control" maxlength="255" value="{{ $val('facebook_url') }}" placeholder="https://www.facebook.com/votre-page">
                            </div>
                            <div class="form-group">
                                <label for="instagram_url"><i class="fa fa-instagram"></i> Lien Instagram</label>
                                <input type="url" name="instagram_url" id="instagram_url" class="form-control" maxlength="255" value="{{ $val('instagram_url') }}" placeholder="https://www.instagram.com/votre-compte">
                            </div>
                            <div class="form-group">
                                <label for="whatsapp_number"><i class="fa fa-whatsapp"></i> Numéro WhatsApp</label>
                                <input type="text" name="whatsapp_number" id="whatsapp_number" class="form-control" maxlength="20" value="{{ $val('whatsapp_number') }}" placeholder="21620123456">
                                <p class="help-block">Format international conseillé. Un numéro tunisien à 8 chiffres est complété automatiquement avec 216.</p>
                            </div>
                        </div>

                        {{-- Commande --}}
                        <div class="tab-pane" id="cz_checkout">
                            <div class="form-group">
                                <label for="checkout_note">Note affichée sur la page de commande</label>
                                <textarea name="checkout_note" id="checkout_note" class="form-control" rows="2" maxlength="300">{{ $val('checkout_note') }}</textarea>
                                <p class="help-block">Laissez vide pour ne rien afficher.</p>
                            </div>
                            <div class="form-group">
                                <label for="success_message">Message de confirmation</label>
                                <textarea name="success_message" id="success_message" class="form-control" rows="2" maxlength="300">{{ $val('success_message') }}</textarea>
                                <p class="help-block">Affiché au client une fois sa commande envoyée.</p>
                            </div>
                        </div>

                        {{-- Référencement --}}
                        <div class="tab-pane" id="cz_seo">
                            <div class="form-group">
                                <label for="meta_description">Description pour les moteurs de recherche</label>
                                <textarea name="meta_description" id="meta_description" class="form-control" rows="3" maxlength="160">{{ $val('meta_description') }}</textarea>
                                <p class="help-block">Une ou deux phrases (160 caractères maximum) affichées sous le titre de votre boutique dans les résultats Google.</p>
                            </div>
                        </div>

                    </div>
                </div>
            </div>

            {{-- ===================== Preview + actions ===================== --}}
            <div class="col-md-4">
                <div class="box box-primary cz-sticky">
                    <div class="box-header with-border">
                        <h3 class="box-title"><i class="fa fa-eye"></i> Aperçu</h3>
                    </div>
                    <div class="box-body">
                        <div class="cz-preview pv-card-shadow" id="cz_preview">
                            <div class="pv-announce" id="pv_announce" style="display:none;"></div>
                            <div class="pv-nav">
                                <span class="pv-brand" id="pv_brand"></span>
                                <span class="pv-search" id="pv_search"></span>
                                <span class="pv-cart"><i class="fa fa-shopping-bag"></i> 0,00 DT</span>
                            </div>
                            <div class="pv-cats" id="pv_cats"><span>Informatique ▾</span><span>Téléphonie ▾</span><span>Impression</span></div>
                            <div class="pv-carousel">Carrousel</div>
                            <div class="pv-tiles"><span></span><span></span><span></span><span></span></div>
                            <div class="pv-hero" id="pv_hero">
                                <div class="pv-hero-title" id="pv_hero_title"></div>
                                <div class="pv-hero-sub" id="pv_hero_sub"></div>
                            </div>
                            <div class="pv-brands" id="pv_brands"><span>Marque A</span><span>Marque B</span><span>Marque C</span></div>
                            <div class="pv-grid">
                                @for($i = 0; $i < 4; $i++)
                                    <div class="pv-card">
                                        <div class="pv-img"></div>
                                        <div class="pv-body">
                                            Produit {{ $i + 1 }}
                                            <div class="pv-price">49,00 DT</div>
                                            <span class="pv-btn">Ajouter</span>
                                        </div>
                                    </div>
                                @endfor
                            </div>
                            <div class="pv-footer">
                                <strong id="pv_footer_name"></strong>
                                <div id="pv_about"></div>
                            </div>
                        </div>
                        <p class="text-muted" style="margin:8px 0 0;font-size:12px;">Aperçu simplifié, mis à jour pendant la saisie. Enregistrez pour l'appliquer à la boutique.</p>
                    </div>
                    <div class="box-footer">
                        <button type="submit" class="btn btn-primary btn-block btn-lg"><i class="fa fa-save"></i> Enregistrer</button>
                        @if($store_url)
                            <a href="{{ $store_url }}" target="_blank" class="btn btn-default btn-block"><i class="fa fa-external-link"></i> Voir lien en ligne</a>
                        @endif
                        <button type="button" class="btn btn-link btn-block text-danger" id="cz_reset_btn"><i class="fa fa-undo"></i> Revenir à l'apparence par défaut</button>
                    </div>
                </div>
            </div>
        </div>
    </form>

    <form method="POST" action="{{ route('ecom.customizer.reset') }}" id="cz_reset_form" style="display:none;">
        @csrf
    </form>
</section>
@endsection

@section('javascript')
<script>
$(function () {
    var BRAND = @json($business->name);
    var HERO_URL = @json($hero_url);
    var RADII = { rounded: '8px', pill: '999px', square: '0' };
    var pickedImage = null;

    function rgb(hex) {
        return [parseInt(hex.substr(1, 2), 16), parseInt(hex.substr(3, 2), 16), parseInt(hex.substr(5, 2), 16)];
    }
    function isLight(hex) {
        var c = rgb(hex);
        return ((c[0] * 299) + (c[1] * 587) + (c[2] * 114)) / 1000 >= 160;
    }
    function rgba(hex, a) {
        var c = rgb(hex);
        return 'rgba(' + c[0] + ',' + c[1] + ',' + c[2] + ',' + a + ')';
    }

    function updatePreview() {
        var $pv = $('#cz_preview');
        var el = $pv[0];
        var primary = $('#primary_color').val();
        var secondary = $('#secondary_color').val();
        var dark = $('#dark_color').val();

        el.style.setProperty('--pv-primary', primary);
        el.style.setProperty('--pv-secondary', secondary);
        el.style.setProperty('--pv-dark', dark);
        el.style.setProperty('--pv-bg', $('#background_color').val());
        el.style.setProperty('--pv-on-primary', isLight(primary) ? '#1f2933' : '#ffffff');
        el.style.setProperty('--pv-footer', isLight(dark) ? '#1f2933' : '#ffffff');
        el.style.setProperty('--pv-radius', RADII[$('#button_style').val()] || '8px');
        $pv.removeClass('pv-card-shadow pv-card-border pv-card-flat').addClass('pv-card-' + $('#card_style').val());

        var announce = $('#announcement_text').val();
        $('#pv_announce').text(announce).toggle($('#announcement_enabled').is(':checked') && announce !== '');
        $('#pv_brand, #pv_footer_name').text(BRAND);
        $('#pv_search').toggle($('#show_search').is(':checked'));
        $('#pv_cats').toggle($('#show_categories').is(':checked'));
        $('#pv_brands').toggle($('#show_brands').is(':checked'));

        var heroImage = pickedImage || ($('#remove_hero_image').is(':checked') ? null : HERO_URL);
        $('#pv_hero').toggle($('#show_hero').is(':checked')).css('background-image',
            heroImage
                ? 'linear-gradient(135deg,' + rgba(primary, .85) + ',' + rgba(secondary, .85) + '), url("' + heroImage + '")'
                : '');
        $('#pv_hero_title').text($('#hero_title').val() || BRAND);
        $('#pv_hero_sub').text($('#hero_subtitle').val());

        var perRow = parseInt($('input[name=products_per_row]:checked').val(), 10) || 4;
        $('#cz_preview .pv-card').css('flex-basis', 'calc(' + (100 / perRow) + '% - 6px)');
        $('#cz_preview .pv-btn').toggle($('#show_add_to_cart').is(':checked'));
        $('#pv_about').text($('#about_text').val());
    }

    $('#customizer_form').on('input change', updatePreview);

    $('#hero_image').on('change', function () {
        pickedImage = this.files && this.files[0] ? URL.createObjectURL(this.files[0]) : null;
        updatePreview();
    });

    $('.cz-preset').on('click', function () {
        $('#primary_color').val($(this).data('primary'));
        $('#secondary_color').val($(this).data('secondary'));
        updatePreview();
    });

    $('#cz_reset_btn').on('click', function () {
        var message = 'Tous les réglages seront effacés et la boutique retrouvera son apparence par défaut.';
        if (typeof swal === 'function') {
            swal({ title: 'Revenir à l\'apparence par défaut ?', text: message, icon: 'warning', buttons: true, dangerMode: true })
                .then(function (confirmed) { if (confirmed) { $('#cz_reset_form').submit(); } });
        } else if (confirm(message)) {
            $('#cz_reset_form').submit();
        }
    });

    updatePreview();
});
</script>
@endsection
