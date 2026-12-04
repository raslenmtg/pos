@extends('layouts.app')

@section('title', 'Images & offres')

@php
    $groups = [
        'slide' => [
            'rows'  => $slides,
            'icon'  => 'fa-picture-o',
            'label' => 'Carrousel',
            'hint'  => 'Grandes images en haut de la page d\'accueil, qui défilent sur toute la largeur de la page. Format conseillé : 1920 × 640 px (paysage). Largeur minimale : '.$min_widths['slide'].' px.',
            'thumb' => 220,
        ],
        'promo' => [
            'rows'  => $promos,
            'icon'  => 'fa-fire',
            'label' => 'Offres',
            'hint'  => 'Images d\'offres affichées sous le carrousel, 4 par ligne. Format conseillé : 800 × 600 px (4:3). Largeur minimale : '.$min_widths['promo'].' px. Chaque image peut mener directement à la fiche d\'un produit.',
            'thumb' => 120,
        ],
    ];
@endphp

@section('css')
<style>
    .bn-table > tbody > tr > td { vertical-align: middle; }
    .bn-thumb { object-fit: cover; border-radius: 4px; border: 1px solid #d2d6de; background: #f4f5f7; }
    .bn-order form { display: inline; }
</style>
@endsection

@section('content')
<section class="content-header">
    <h1>Images &amp; offres
        <small>Le carrousel d'accueil et les images d'offres de votre boutique</small>
    </h1>
</section>

<section class="content">
    @if($errors->any())
        <div class="alert alert-danger">
            <strong>L'image n'a pas pu être enregistrée :</strong>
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

    <div class="nav-tabs-custom">
        <ul class="nav nav-tabs">
            @foreach($groups as $type => $group)
                <li class="{{ $tab === $type ? 'active' : '' }}">
                    <a href="#bn_{{ $type }}" data-toggle="tab">
                        <i class="fa {{ $group['icon'] }}"></i> {{ $group['label'] }}
                        <span class="badge">{{ count($group['rows']) }} / {{ $limits[$type] }}</span>
                    </a>
                </li>
            @endforeach
            @if($store_url)
                <li class="pull-right"><a href="{{ $store_url }}" target="_blank"><i class="fa fa-external-link"></i> Voir lien en ligne</a></li>
            @endif
        </ul>
        <div class="tab-content">
            @foreach($groups as $type => $group)
                <div class="tab-pane {{ $tab === $type ? 'active' : '' }}" id="bn_{{ $type }}">
                    <div class="row" style="margin-bottom:12px;">
                        <div class="col-sm-9">
                            <p class="text-muted" style="margin:6px 0;">
                                {{ $group['hint'] }}
                                JPG, PNG ou WebP, 3 Mo maximum, {{ $limits[$type] }} images au plus.
                            </p>
                        </div>
                        <div class="col-sm-3 text-right">
                            <button type="button" class="btn btn-primary bn-add" data-type="{{ $type }}"
                                    @if(count($group['rows']) >= $limits[$type]) disabled title="Limite atteinte" @endif>
                                <i class="fa fa-plus"></i> Ajouter une image
                            </button>
                        </div>
                    </div>

                    <div class="table-responsive">
                        <table class="table table-bordered table-hover bn-table">
                            <thead>
                                <tr>
                                    <th style="width:90px;">Ordre</th>
                                    <th>Aperçu</th>
                                    <th>Titre et lien</th>
                                    <th style="width:110px;">Statut</th>
                                    <th style="width:170px;">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                @if(count($group['rows']) === 0)
                                    <tr><td colspan="5" class="text-center text-muted" style="padding:28px;">Aucune image pour le moment.</td></tr>
                                @endif
                                @foreach($group['rows'] as $i => $banner)
                                    @php
                                        $payload = [
                                            'type'          => $banner->type,
                                            'id'            => $banner->id,
                                            'title'         => (string) $banner->title,
                                            'link_type'     => $banner->link_type,
                                            'product_id'    => $banner->product_id,
                                            'product_label' => $product_labels[$banner->product_id] ?? '',
                                            'category_id'   => $banner->category_id,
                                            'url'           => (string) $banner->url,
                                            'is_active'     => (bool) $banner->is_active,
                                            'image'         => $image_url.'/'.$banner->image,
                                        ];
                                    @endphp
                                    <tr>
                                        <td class="bn-order" style="white-space:nowrap;">
                                            <form method="POST" action="{{ route('ecom.customizer.banners.move', $banner->id) }}">
                                                @csrf
                                                <input type="hidden" name="direction" value="up">
                                                <button type="submit" class="btn btn-xs btn-default" title="Monter" @if($i === 0) disabled @endif><i class="fa fa-arrow-up"></i></button>
                                            </form>
                                            <form method="POST" action="{{ route('ecom.customizer.banners.move', $banner->id) }}">
                                                @csrf
                                                <input type="hidden" name="direction" value="down">
                                                <button type="submit" class="btn btn-xs btn-default" title="Descendre" @if($i === count($group['rows']) - 1) disabled @endif><i class="fa fa-arrow-down"></i></button>
                                            </form>
                                        </td>
                                        <td>
                                            <img class="bn-thumb" src="{{ $image_url.'/'.$banner->image }}" alt="" style="width:{{ $group['thumb'] }}px;height:{{ $type === 'slide' ? 65 : 90 }}px;">
                                        </td>
                                        <td>
                                            <strong>{{ $banner->title ?: '—' }}</strong><br>
                                            <small class="text-muted">
                                                @if($banner->link_type === 'product')
                                                    <i class="fa fa-cube"></i> Produit : {{ $product_labels[$banner->product_id] ?? 'produit introuvable' }}
                                                @elseif($banner->link_type === 'category')
                                                    <i class="fa fa-sitemap"></i> Catégorie : {{ $category_options[$banner->category_id] ?? 'catégorie introuvable' }}
                                                @elseif($banner->link_type === 'url')
                                                    <i class="fa fa-link"></i> {{ $banner->url }}
                                                @else
                                                    <i class="fa fa-ban"></i> Aucun lien
                                                @endif
                                            </small>
                                        </td>
                                        <td>
                                            <form method="POST" action="{{ route('ecom.customizer.banners.toggle', $banner->id) }}">
                                                @csrf
                                                <button type="submit" class="btn btn-xs {{ $banner->is_active ? 'btn-success' : 'btn-default' }}" title="Afficher ou masquer sur la boutique">
                                                    <i class="fa {{ $banner->is_active ? 'fa-eye' : 'fa-eye-slash' }}"></i> {{ $banner->is_active ? 'Affichée' : 'Masquée' }}
                                                </button>
                                            </form>
                                        </td>
                                        <td>
                                            <button type="button" class="btn btn-xs btn-primary bn-edit" data-banner="{{ json_encode($payload) }}">
                                                <i class="fa fa-pencil"></i> Modifier
                                            </button>
                                            <form method="POST" action="{{ route('ecom.customizer.banners.destroy', $banner->id) }}" style="display:inline;"
                                                  onsubmit="return confirm('Supprimer définitivement cette image ?');">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="btn btn-xs btn-danger"><i class="fa fa-trash"></i> Supprimer</button>
                                            </form>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            @endforeach
        </div>
    </div>
</section>

{{-- One form for adding and editing --}}
<div class="modal fade" id="bn_modal" tabindex="-1" role="dialog">
    <div class="modal-dialog modal-lg" role="document">
        <form method="POST" id="bn_form" action="{{ route('ecom.customizer.banners.store') }}" enctype="multipart/form-data" class="modal-content">
            @csrf
            <input type="hidden" name="type" id="bn_type" value="slide">
            <input type="hidden" name="_banner_id" id="bn_banner_id" value="">
            <div class="modal-header">
                <button type="button" class="close" data-dismiss="modal" aria-label="Fermer"><span aria-hidden="true">&times;</span></button>
                <h4 class="modal-title" id="bn_modal_title">Ajouter une image</h4>
            </div>
            <div class="modal-body">
                <div class="form-group">
                    <label for="bn_image">Image</label>
                    <input type="file" name="image" id="bn_image" accept="image/png,image/jpeg,image/webp">
                    <p class="help-block" id="bn_image_help"></p>
                    <img id="bn_current" src="" alt="" style="display:none;max-width:280px;max-height:110px;border-radius:4px;border:1px solid #d2d6de;">
                </div>
                <div class="form-group">
                    <label for="bn_title">Titre <small class="text-muted">(facultatif — décrit l'image pour l'accessibilité)</small></label>
                    <input type="text" name="title" id="bn_title" class="form-control" maxlength="120" placeholder="Ex. Soldes d'hiver">
                </div>
                <div class="form-group">
                    <label for="bn_link_type">Au clic sur l'image</label>
                    <select name="link_type" id="bn_link_type" class="form-control">
                        @foreach($link_types as $key => $label)
                            <option value="{{ $key }}">{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="form-group bn-link bn-link-product" style="display:none;">
                    <label for="bn_product_id">Produit</label>
                    <select name="product_id" id="bn_product_id" class="form-control" style="width:100%;"></select>
                    <p class="help-block">Tapez le nom ou le SKU. Seuls les produits en vente sur la boutique en ligne sont proposés ; le client arrive directement sur leur fiche.</p>
                </div>
                <div class="form-group bn-link bn-link-category" style="display:none;">
                    <label for="bn_category_id">Catégorie</label>
                    <select name="category_id" id="bn_category_id" class="form-control">
                        <option value="">— Choisir une catégorie —</option>
                        @foreach($category_options as $id => $label)
                            <option value="{{ $id }}">{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="form-group bn-link bn-link-url" style="display:none;">
                    <label for="bn_url">Adresse web</label>
                    <input type="url" name="url" id="bn_url" class="form-control" maxlength="255" placeholder="https://...">
                </div>
                <div class="checkbox">
                    <label><input type="checkbox" name="is_active" id="bn_active" value="1" checked> Afficher cette image sur la boutique</label>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-default" data-dismiss="modal">Annuler</button>
                <button type="submit" class="btn btn-primary"><i class="fa fa-save"></i> Enregistrer</button>
            </div>
        </form>
    </div>
</div>
@endsection

@section('javascript')
<script>
$(function () {
    var STORE_URL = @json(route('ecom.customizer.banners.store'));
    var UPDATE_URL = @json(route('ecom.customizer.banners.update', '__ID__'));
    var PRODUCTS_URL = @json(route('ecom.customizer.banners.products'));
    var MIN_WIDTH = @json($min_widths);
    var TYPE_LABEL = { slide: 'du carrousel', promo: 'd\'offre' };
    var OLD = @json(old());

    var $modal = $('#bn_modal');
    var $form = $('#bn_form');

    $('#bn_product_id').select2({
        dropdownParent: $modal,
        width: '100%',
        placeholder: 'Rechercher un produit (nom ou SKU)',
        ajax: {
            url: PRODUCTS_URL,
            dataType: 'json',
            delay: 250,
            data: function (params) { return { q: params.term || '' }; },
            processResults: function (data) { return { results: data.results }; }
        }
    });

    function toggleLinkFields() {
        var type = $('#bn_link_type').val();
        $('.bn-link').hide();
        $('.bn-link-' + type).show();
    }

    function openModal(mode, type, data) {
        $form[0].reset();
        $('#bn_product_id').empty().trigger('change');
        $('#bn_type').val(type);
        $('#bn_banner_id').val(mode === 'edit' ? data.id : '');
        $('#bn_current').hide().attr('src', '');
        $('#bn_image').prop('required', mode !== 'edit');

        var help = 'JPG, PNG ou WebP, 3 Mo maximum. Largeur minimale : ' + MIN_WIDTH[type] + ' px.';

        if (mode === 'edit') {
            var id = parseInt(data.id, 10);
            $form.attr('action', UPDATE_URL.replace('__ID__', String(id)));
            $('#bn_modal_title').text('Modifier l\'image ' + TYPE_LABEL[type]);
            help += ' Laissez vide pour garder l\'image actuelle.';
            if (data.image) { $('#bn_current').attr('src', data.image).show(); }
        } else {
            $form.attr('action', STORE_URL);
            $('#bn_modal_title').text('Ajouter une image ' + TYPE_LABEL[type]);
        }
        $('#bn_image_help').text(help);

        $('#bn_title').val(data.title || '');
        $('#bn_link_type').val(data.link_type || 'none');
        $('#bn_category_id').val(data.category_id ? String(data.category_id) : '');
        $('#bn_url').val(data.url || '');
        $('#bn_active').prop('checked', data.is_active !== false);

        if (data.product_id) {
            var label = data.product_label || ('Produit n°' + data.product_id);
            $('#bn_product_id').append(new Option(label, data.product_id, true, true)).trigger('change');
        }

        toggleLinkFields();
        $modal.modal('show');
    }

    $('#bn_link_type').on('change', toggleLinkFields);

    $('.bn-add').on('click', function () {
        openModal('create', $(this).data('type'), { is_active: true });
    });

    $('.bn-edit').on('click', function () {
        var data = $(this).data('banner');
        openModal('edit', data.type, data);
    });

    // A failed save comes back with the old input: reopen the form where the user was
    @if($errors->any())
    if (OLD && (OLD.type === 'slide' || OLD.type === 'promo')) {
        openModal(OLD._banner_id ? 'edit' : 'create', OLD.type, {
            id: OLD._banner_id,
            title: OLD.title || '',
            link_type: OLD.link_type || 'none',
            product_id: OLD.product_id || '',
            category_id: OLD.category_id || '',
            url: OLD.url || '',
            is_active: !!OLD.is_active,
            image: ''
        });
    }
    @endif
});
</script>
@endsection
