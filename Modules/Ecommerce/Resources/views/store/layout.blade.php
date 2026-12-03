<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    @if(!empty($store['meta_description']))
        <meta name="description" content="{{ $store['meta_description'] }}">
    @endif
    <title>@yield('title', $business->name)</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@3.4.1/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/4.7.0/css/font-awesome.min.css">
    @if(!empty($store['font_href']))
        <link rel="preconnect" href="https://fonts.googleapis.com">
        <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
        <link rel="stylesheet" href="{{ $store['font_href'] }}">
    @endif
    <style>
        {{-- Colours, font and radius come from the Storefront Customizer (validated server-side) --}}
        {!! $store['css_vars'] !!}
        body { background: var(--ec-bg); font-family: var(--ec-font); }
        /* The storefront follows the width of the page (Bootstrap's .container is fixed at 1170px) */
        .container { width: auto; max-width: 1800px; padding-left: 24px; padding-right: 24px; }
        @media (max-width: 767px) { .container { padding-left: 15px; padding-right: 15px; } }
        .btn-primary { color: var(--ec-on-primary); }
        .store-announcement { background: var(--ec-dark); color: var(--ec-footer-heading); text-align: center; padding: 8px 12px; font-size: 13px; }
        .store-nav { background: #fff; border-bottom: 2px solid #e8eaf0; padding: 14px 0; position: sticky; top: 0; z-index: 100; box-shadow: 0 2px 8px rgba(0,0,0,.06); }
        .store-nav .brand { font-size: 22px; font-weight: 700; color: var(--ec-dark); text-decoration: none; }
        .store-nav .brand:hover { text-decoration: none; color: var(--ec-primary); }
        .store-nav .brand img { margin-right: 8px; vertical-align: middle; max-height: 36px; }
        .cart-widget { display: inline-flex; align-items: center; gap: 12px; color: var(--ec-dark); text-decoration: none; }
        .cart-widget:hover { color: var(--ec-primary); text-decoration: none; }
        .cart-widget .cart-icon { position: relative; font-size: 26px; line-height: 1; }
        .cart-badge { position: absolute; top: -9px; right: -12px; min-width: 20px; height: 20px; padding: 0 5px; background: var(--ec-primary); color: var(--ec-on-primary); border-radius: 10px; font-size: 11px; font-weight: 700; display: flex; align-items: center; justify-content: center; }
        .cart-widget .cart-total { font-weight: 700; font-size: 14px; white-space: nowrap; }

        /* Category menu */
        .store-catnav { background: #fff; border-bottom: 1px solid #e8eaf0; }
        .catnav-list { list-style: none; margin: 0; padding: 0; display: flex; flex-wrap: wrap; justify-content: center; }
        .catnav-item { position: relative; }
        .catnav-link { display: block; padding: 12px 16px; color: var(--ec-dark); font-weight: 600; font-size: 14px; text-decoration: none; border-bottom: 3px solid transparent; }
        .catnav-link:hover, .catnav-item.open > .catnav-link, .catnav-item.active > .catnav-link { color: var(--ec-primary); text-decoration: none; border-bottom-color: var(--ec-primary); }
        .catnav-link .fa { margin-left: 5px; font-size: 12px; transition: transform .15s; }
        .catnav-item.open > .catnav-link .fa { transform: rotate(180deg); }
        .catnav-drop { display: none; position: absolute; top: 100%; left: 0; min-width: 240px; z-index: 90; background: #fff; border: 1px solid #e3e6ee; border-top: 3px solid var(--ec-primary); border-radius: 0 0 8px 8px; box-shadow: 0 10px 28px rgba(0,0,0,.14); padding: 6px 0; }
        .catnav-item:nth-last-child(-n+2) > .catnav-drop { left: auto; right: 0; }
        .catnav-item.open > .catnav-drop { display: block; }
        .catnav-drop a { display: flex; justify-content: space-between; gap: 16px; padding: 8px 18px; color: var(--ec-dark); font-size: 14px; text-decoration: none; }
        .catnav-drop a:hover { background: var(--ec-bg); color: var(--ec-primary); text-decoration: none; }
        .catnav-drop a.catnav-all { font-weight: 700; color: var(--ec-primary); border-bottom: 1px solid #eef0f5; margin-bottom: 4px; }
        .catnav-drop .count { color: #9aa5b1; font-size: 12px; }
        @media(max-width:768px) {
            .catnav-list { justify-content: flex-start; }
            .catnav-link { padding: 10px 12px; }
            .catnav-drop, .catnav-item:nth-last-child(-n+2) > .catnav-drop { position: static; border: 0; box-shadow: none; background: var(--ec-bg); min-width: 0; }
        }

        /* Home: carousel + offer tiles */
        /* Full page width, edge to edge: 3:1 on desktop (480px tall at 1440px, 640px at 1920px), 2:1 on phones */
        .store-carousel { margin: 0 0 24px; overflow: hidden; background: #e9ecf1; }
        .store-carousel .item img { width: 100%; aspect-ratio: 3 / 1; max-height: 640px; min-height: 180px; object-fit: cover; display: block; }
        @media (max-width: 767px) { .store-carousel { margin-bottom: 16px; } .store-carousel .item img { aspect-ratio: 2 / 1; } }
        .store-carousel .carousel-control { background-image: none; width: 64px; opacity: 0; text-shadow: none; transition: opacity .2s; }
        .store-carousel:hover .carousel-control, .store-carousel .carousel-control:focus { opacity: 1; }
        @media (hover: none) { .store-carousel .carousel-control { opacity: 1; } }
        .store-carousel .carousel-control .fa { position: absolute; top: 50%; left: 50%; width: 40px; height: 40px; margin: -20px 0 0 -20px; line-height: 40px; border-radius: 50%; background: rgba(0,0,0,.45); color: #fff; font-size: 22px; text-align: center; }
        .store-carousel .carousel-indicators { margin-bottom: 8px; }
        .store-carousel .carousel-indicators .active { background: var(--ec-primary); border-color: #fff; }
        .promo-grid { margin-top: 20px; }
        .promo-grid > .row > div { margin-bottom: 20px; }
        .promo-tile { display: block; border-radius: 10px; overflow: hidden; background: #fff; box-shadow: 0 2px 8px rgba(0,0,0,.07); transition: transform .2s, box-shadow .2s; }
        a.promo-tile:hover { transform: translateY(-4px); box-shadow: 0 8px 24px rgba(0,0,0,.14); }
        .promo-tile img { width: 100%; aspect-ratio: 4 / 3; object-fit: cover; display: block; }

        /* Listing: heading, filter chips, brand label on cards */
        .listing-head { padding-top: 8px; margin-bottom: 18px; }
        .listing-head h2 { font-size: 24px; font-weight: 700; color: var(--ec-dark); margin: 6px 0 4px; }
        .listing-head .count { color: #8a95a3; font-size: 14px; font-weight: 400; }
        .chip-bar { display: flex; flex-wrap: wrap; align-items: center; gap: 8px; margin: 0 0 20px; }
        .chip-bar-label { font-weight: 700; color: var(--ec-dark); margin-right: 4px; font-size: 14px; }
        .store-chip { display: inline-block; padding: 5px 14px; border-radius: 999px; background: #fff; border: 1px solid #dfe3ea; color: var(--ec-dark); font-size: 13px; text-decoration: none; }
        .store-chip small { color: #9aa5b1; margin-left: 3px; }
        .store-chip:hover { border-color: var(--ec-primary); color: var(--ec-primary); text-decoration: none; }
        .store-chip.active { background: var(--ec-primary); border-color: var(--ec-primary); color: var(--ec-on-primary); }
        .store-chip.active small { color: inherit; opacity: .8; }
        .store-chip.clear { background: transparent; border-style: dashed; color: #6c757d; }
        .product-card .product-brand { display: block; font-size: 11px; letter-spacing: .8px; text-transform: uppercase; color: #8a95a3; margin-bottom: 3px; text-decoration: none; }
        .product-card .product-brand:hover { color: var(--ec-primary); text-decoration: none; }
        .search-bar input { border-radius: 20px 0 0 20px; border-right: none; }
        .search-bar .btn { border-radius: 0 20px 20px 0; background: var(--ec-primary); color: var(--ec-on-primary); border: 1px solid var(--ec-primary); }
        /* Product grid: CSS grid (not floats) so cards of different heights never leave gaps or stagger.
           4 per row = 25% of the page, 3 per row = a third. Fewer columns on tablets and phones. */
        .product-grid { display: grid; gap: 24px; grid-template-columns: repeat(4, minmax(0, 1fr)); margin-bottom: 8px; }
        .product-grid.cols-2 { grid-template-columns: repeat(2, minmax(0, 1fr)); }
        .product-grid.cols-3 { grid-template-columns: repeat(3, minmax(0, 1fr)); }
        @media (max-width: 1199px) { .product-grid.cols-4 { grid-template-columns: repeat(3, minmax(0, 1fr)); } }
        @media (max-width: 767px) { .product-grid, .product-grid.cols-3, .product-grid.cols-4 { grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 12px; } }
        .product-card { display: flex; flex-direction: column; background: #fff; border-radius: 10px; box-shadow: 0 2px 8px rgba(0,0,0,.07); transition: transform .2s, box-shadow .2s; overflow: hidden; }
        .product-card:hover { transform: translateY(-4px); box-shadow: 0 8px 24px rgba(0,0,0,.12); }
        body.card-border .product-card { box-shadow: none; border: 1px solid #e3e6ee; }
        body.card-border .product-card:hover { box-shadow: 0 4px 14px rgba(0,0,0,.08); }
        body.card-flat .product-card { box-shadow: none; }
        body.card-flat .product-card:hover { box-shadow: none; transform: none; }
        .product-card .product-img { width: 100%; aspect-ratio: 1 / 1; background: #f0f2f5; display: flex; align-items: center; justify-content: center; overflow: hidden; }
        .product-card .product-img img { width: 100%; height: 100%; object-fit: cover; display: block; }
        .product-card .product-img .no-img { font-size: 64px; color: #c8d0da; }
        .product-card .card-body { flex: 1; display: flex; flex-direction: column; padding: 16px 18px 18px; }
        .product-card .product-name { font-weight: 600; font-size: 16px; line-height: 1.35; color: var(--ec-dark); margin: 0 0 8px; min-height: 2.7em; display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden; }
        .product-card .product-price { color: var(--ec-primary); font-size: 20px; font-weight: 700; }
        .product-card .card-body form { margin-top: auto; padding-top: 12px; }
        .product-card .btn-add { width: 100%; border-radius: var(--ec-radius); background: var(--ec-primary); border-color: var(--ec-primary); color: var(--ec-on-primary); }
        .product-card .btn-add:hover { background: var(--ec-primary-dark); border-color: var(--ec-primary-dark); color: var(--ec-on-primary); }
        .store-footer { background: var(--ec-dark); color: var(--ec-footer-text); padding: 32px 0 24px; margin-top: 48px; font-size: 14px; }
        .store-footer h5 { color: var(--ec-footer-heading); margin: 0; font-size: 18px; }
        .store-footer h6 { color: var(--ec-footer-heading); margin: 0; font-size: 12px; letter-spacing: 1px; }
        .store-footer p { margin: 0; color: var(--ec-footer-text); }
        .store-footer .mb-1 { margin-bottom: 5px; }
        .store-footer .mb-2 { margin-bottom: 10px; }
        .store-footer .mb-3 { margin-bottom: 15px; }
        .store-footer .mb-0 { margin-bottom: 0; }
        .store-footer hr { border-color: rgba(128,128,128,.35); margin: 24px 0; }
        .store-footer .store-social { margin-top: 14px; }
        .store-footer .store-social a { display: inline-block; width: 34px; height: 34px; line-height: 34px; text-align: center; border-radius: 50%; background: rgba(128,128,128,.25); color: var(--ec-footer-heading); margin-right: 6px; font-size: 16px; text-decoration: none; }
        .store-footer .store-social a:hover { background: var(--ec-primary); color: var(--ec-on-primary); }
        .text-right-sm { text-align: right; }
        @media(max-width:768px) { .text-right-sm { text-align: center; } }
        .store-footer strong { color: var(--ec-footer-heading); }
        .breadcrumb { background: transparent; padding: 8px 0; font-size: 13px; }
        .page-hero { background: linear-gradient(135deg, var(--ec-primary) 0%, var(--ec-secondary) 100%); background-size: cover; background-position: center; color: var(--ec-on-primary); padding: 40px 0 32px; margin-bottom: 32px; }
        .page-hero h1 { font-size: 28px; font-weight: 700; margin: 0; }
        .page-hero p { opacity: .85; margin: 6px 0 0; }
        .alert { border-radius: 8px; }
        @media(max-width:768px) { .product-card .card-body { padding: 12px; } .product-card .product-name { font-size: 14px; } .product-card .product-price { font-size: 17px; } }
    </style>
    @stack('styles')
</head>
<body class="card-{{ $store['card_style'] }}">
@if($store['announcement_enabled'] && $store['announcement_text'] !== '')
    <div class="store-announcement">{{ $store['announcement_text'] }}</div>
@endif
<nav class="store-nav">
    <div class="container">
        <div class="row">
            <div class="col-sm-3 col-xs-6">
                <a href="{{ route('ecom.dev.index', $subdomain) }}" class="brand">
                    @if($store['show_logo_nav'] && $business->logo)
                        <img src="{{ asset('uploads/business_logos/'.$business->logo) }}" alt="">
                    @endif
                    {{ $business->name }}
                </a>
            </div>
            <div class="col-sm-6 hidden-xs">
                @if($store['show_search'])
                    <form action="{{ route('ecom.dev.index', $subdomain) }}" method="GET" class="input-group search-bar">
                        <input type="text" name="q" class="form-control" placeholder="Rechercher un produit..." value="{{ request('q') }}">
                        <span class="input-group-btn">
                            <button class="btn" type="submit"><i class="fa fa-search"></i></button>
                        </span>
                    </form>
                @endif
            </div>
            <div class="col-sm-3 col-xs-6 text-right">
                <a href="{{ route('ecom.dev.cart', $subdomain) }}" class="cart-widget" title="Voir le panier">
                    <span class="cart-icon">
                        <i class="fa fa-shopping-bag"></i>
                        <span class="cart-badge">{{ (int) ($cart_count ?? 0) }}</span>
                    </span>
                    <span class="cart-total">{{ number_format((float) ($cart_total ?? 0), 2) }} DT</span>
                </a>
            </div>
        </div>
    </div>
</nav>

@if($store['show_categories'] && ! empty($menu_categories))
    <div class="store-catnav">
        <div class="container">
            <ul class="catnav-list">
                @foreach($menu_categories as $cat)
                    @php($is_active_cat = ! empty($active_category) && $active_category['id'] === $cat['id'])
                    <li class="catnav-item {{ ! empty($cat['children']) ? 'has-children' : '' }} {{ $is_active_cat ? 'active' : '' }}">
                        <a class="catnav-link" href="{{ route('ecom.dev.index', ['subdomain' => $subdomain, 'category' => $cat['id']]) }}"
                           @if(! empty($cat['children'])) aria-haspopup="true" aria-expanded="false" @endif>
                            {{ $cat['name'] }}@if(! empty($cat['children'])) <i class="fa fa-angle-down"></i>@endif
                        </a>
                        @if(! empty($cat['children']))
                            <div class="catnav-drop">
                                <a class="catnav-all" href="{{ route('ecom.dev.index', ['subdomain' => $subdomain, 'category' => $cat['id']]) }}">
                                    <span>Voir tout : {{ $cat['name'] }}</span><span class="count">{{ $cat['count'] }}</span>
                                </a>
                                @foreach($cat['children'] as $child)
                                    <a href="{{ route('ecom.dev.index', ['subdomain' => $subdomain, 'sub' => $child['id']]) }}">
                                        <span>{{ $child['name'] }}</span><span class="count">{{ $child['count'] }}</span>
                                    </a>
                                @endforeach
                            </div>
                        @endif
                    </li>
                @endforeach
            </ul>
        </div>
    </div>
@endif

<div id="store-content">
    @if(session('success'))
        <div class="container" style="margin-top:12px">
            <div class="alert alert-success">{{ session('success') }}</div>
        </div>
    @endif
    @if(session('error'))
        <div class="container" style="margin-top:12px">
            <div class="alert alert-danger">{{ session('error') }}</div>
        </div>
    @endif
    <div style="min-height: calc(100vh - 250px);">
        @yield('content')
    </div>
</div>

@php($location = $business->locations->first())
@php($has_social = $store['facebook_url'] !== '' || $store['instagram_url'] !== '' || $store['whatsapp_url'] !== '')
<footer class="store-footer">
    <div class="container">
        <div class="row">
            <div class="{{ $store['show_contact'] ? 'col-sm-4' : 'col-sm-12' }} col-xs-12">
                @if($business->logo)
                    <img src="{{ asset('uploads/business_logos/'.$business->logo) }}" alt="{{ $business->name }}" height="40" class="mb-2">
                @endif
                <h5 class="mb-3">{{ $business->name }}</h5>
                @if($store['about_text'] !== '')
                    <p>{!! nl2br(e($store['about_text'])) !!}</p>
                @endif
                @if($has_social)
                    <div class="store-social">
                        @if($store['facebook_url'] !== '')
                            <a href="{{ $store['facebook_url'] }}" target="_blank" rel="noopener noreferrer" title="Facebook"><i class="fa fa-facebook"></i></a>
                        @endif
                        @if($store['instagram_url'] !== '')
                            <a href="{{ $store['instagram_url'] }}" target="_blank" rel="noopener noreferrer" title="Instagram"><i class="fa fa-instagram"></i></a>
                        @endif
                        @if($store['whatsapp_url'] !== '')
                            <a href="{{ $store['whatsapp_url'] }}" target="_blank" rel="noopener noreferrer" title="WhatsApp"><i class="fa fa-whatsapp"></i></a>
                        @endif
                    </div>
                @endif
            </div>
            @if($store['show_contact'])
                <div class="col-sm-4 col-xs-6">
                    <h6 class="text-uppercase mb-2">Adresse</h6>
                    @if($location)
                        <p class="mb-1">{{ $location->landmark }}, {{ $location->city }}</p>
                        <p class="mb-1">{{ $location->state }}, {{ $location->zip_code }}</p>
                        <p class="mb-1">{{ $location->country }}</p>
                    @endif
                </div>
                <div class="col-sm-4 col-xs-6">
                    <h6 class="text-uppercase mb-2">Contact</h6>
                    @if($location)
                        @if($location->mobile)
                            <p class="mb-1"><i class="fa fa-phone" style="width: 20px;"></i> {{ $location->mobile }}</p>
                        @endif
                        @if($location->email)
                            <p class="mb-1"><i class="fa fa-envelope" style="width: 20px;"></i> {{ $location->email }}</p>
                        @endif
                    @endif
                </div>
            @endif
        </div>
        <hr>
        <div class="row">
            <div class="col-sm-6 col-xs-12">
                <p class="mb-0" style="font-size: 12px;">&copy; {{ date('Y') }} {{ $business->name }}. Tous droits réservés.</p>
            </div>
            <div class="col-sm-6 col-xs-12 text-right-sm">
                <p class="mb-0" style="font-size: 12px;">Publié par <strong>Simplex Gestion</strong></p>
            </div>
        </div>
    </div>
</footer>

<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@3.4.1/dist/js/bootstrap.min.js"></script>
<script>
    // Category menu: a click opens the sub-categories (without JS the link goes to the category page)
    $(function () {
        function closeMenus() {
            $('.catnav-item.open').removeClass('open').children('.catnav-link').attr('aria-expanded', 'false');
        }

        $('.catnav-item.has-children > .catnav-link').on('click', function (e) {
            e.preventDefault();
            var $item = $(this).parent();
            var opening = !$item.hasClass('open');
            closeMenus();
            if (opening) {
                $item.addClass('open');
                $(this).attr('aria-expanded', 'true');
            }
        });

        $(document).on('click', function (e) {
            if (!$(e.target).closest('.catnav-item').length) { closeMenus(); }
        });
        $(document).on('keydown', function (e) {
            if (e.key === 'Escape') { closeMenus(); }
        });
    });
</script>
@stack('scripts')
</body>
</html>
