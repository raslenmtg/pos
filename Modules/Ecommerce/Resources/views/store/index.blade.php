@extends('ecommerce::store.layout')

@section('title', (! empty($active_sub) ? $active_sub['name'] : (! empty($active_category) ? $active_category['name'] : 'Boutique')).' — '.$business->name)

@php
    // URL of the listing with the visitor's current filters, minus $drop, plus $set
    $listing = function (array $set = [], array $drop = []) use ($subdomain, $filters) {
        $params = array_filter(
            array_diff_key($filters, array_flip($drop)),
            fn ($value) => $value !== null && $value !== ''
        );

        return route('ecom.dev.index', array_merge(['subdomain' => $subdomain], $params, $set));
    };

    $has_filters = $filters['q'] !== '' || $filters['category'] || $filters['sub'] || $filters['brand'];
    $has_banners = ! empty($slides) || ! empty($promos);

    // Heading of a filtered listing
    $brand_name = null;
    foreach ($brands as $brand) {
        if ($brand['id'] === $filters['brand']) {
            $brand_name = $brand['name'];
        }
    }
    $parts = [];
    if (! empty($active_sub)) {
        $parts[] = $active_sub['name'];
    } elseif (! empty($active_category)) {
        $parts[] = $active_category['name'];
    }
    if ($filters['q'] !== '') {
        $parts[] = 'Recherche « '.$filters['q'].' »';
    }
    if ($brand_name) {
        $parts[] = $brand_name;
    }
    $heading = $parts ? implode(' · ', $parts) : 'Tous les produits';
@endphp

@section('content')
{{-- ============ Home: big carousel, offer tiles, then the page banner ============ --}}
@if($is_home && ! empty($slides))
    <div class="container">
        <div id="store-carousel" class="carousel slide store-carousel" data-ride="carousel" data-interval="{{ $store['carousel_data_interval'] }}">
            @if(count($slides) > 1)
                <ol class="carousel-indicators">
                    @foreach($slides as $i => $slide)
                        <li data-target="#store-carousel" data-slide-to="{{ $i }}" class="{{ $i === 0 ? 'active' : '' }}"></li>
                    @endforeach
                </ol>
            @endif
            <div class="carousel-inner" role="listbox">
                @foreach($slides as $i => $slide)
                    <div class="item {{ $i === 0 ? 'active' : '' }}">
                        @if($slide['href'])
                            <a href="{{ $slide['href'] }}">
                                <img src="{{ asset('uploads/storefront/banners/'.$slide['image']) }}" alt="{{ $slide['title'] !== '' ? $slide['title'] : $business->name }}" @if($i > 0) loading="lazy" @endif>
                            </a>
                        @else
                            <img src="{{ asset('uploads/storefront/banners/'.$slide['image']) }}" alt="{{ $slide['title'] !== '' ? $slide['title'] : $business->name }}" @if($i > 0) loading="lazy" @endif>
                        @endif
                    </div>
                @endforeach
            </div>
            @if(count($slides) > 1)
                <a class="left carousel-control" href="#store-carousel" role="button" data-slide="prev">
                    <i class="fa fa-angle-left"></i><span class="sr-only">Précédent</span>
                </a>
                <a class="right carousel-control" href="#store-carousel" role="button" data-slide="next">
                    <i class="fa fa-angle-right"></i><span class="sr-only">Suivant</span>
                </a>
            @endif
        </div>
    </div>
@endif

@if($is_home && ! empty($promos))
    <div class="container promo-grid">
        <div class="row">
            @foreach($promos as $promo)
                <div class="col-xs-6 col-sm-3">
                    @if($promo['href'])
                        <a class="promo-tile" href="{{ $promo['href'] }}">
                            <img src="{{ asset('uploads/storefront/banners/'.$promo['image']) }}" alt="{{ $promo['title'] !== '' ? $promo['title'] : $business->name }}" loading="lazy">
                        </a>
                    @else
                        <div class="promo-tile">
                            <img src="{{ asset('uploads/storefront/banners/'.$promo['image']) }}" alt="{{ $promo['title'] !== '' ? $promo['title'] : $business->name }}" loading="lazy">
                        </div>
                    @endif
                </div>
            @endforeach
        </div>
    </div>
@endif

@if($is_home && $store['show_hero'])
    <div class="page-hero"
         @if($store['hero_image'] !== '')
         style="background-image: {{ $store['hero_overlay'] }}, url('{{ asset('uploads/storefront/'.$store['hero_image']) }}');"
         @endif>
        <div class="container">
            <h1><i class="fa fa-store"></i> {{ $store['hero_title'] !== '' ? $store['hero_title'] : $business->name }}</h1>
            @if($store['hero_subtitle'] !== '')
                <p>{{ $store['hero_subtitle'] }}</p>
            @endif
        </div>
    </div>
@elseif($is_home && ! $has_banners)
    <div style="height:24px;"></div>
@endif

{{-- ============ Filtered listing: breadcrumb + heading ============ --}}
@if(! $is_home)
    <div class="container listing-head">
        <ol class="breadcrumb" style="margin:0;padding:0;">
            <li><a href="{{ route('ecom.dev.index', $subdomain) }}">Boutique</a></li>
            @if(! empty($active_category))
                @if(! empty($active_sub))
                    <li><a href="{{ $listing(['category' => $active_category['id']], ['category', 'sub']) }}">{{ $active_category['name'] }}</a></li>
                    <li class="active">{{ $active_sub['name'] }}</li>
                @else
                    <li class="active">{{ $active_category['name'] }}</li>
                @endif
            @endif
        </ol>
        <h2>{{ $heading }} <span class="count">({{ $products->total() }} produit(s))</span></h2>
    </div>
@endif

<div class="container">
    {{-- Sub-categories of the active category --}}
    @if(! empty($active_category) && ! empty($active_category['children']))
        <div class="chip-bar">
            <span class="chip-bar-label">Sous-catégories</span>
            <a class="store-chip {{ empty($active_sub) ? 'active' : '' }}" href="{{ $listing(['category' => $active_category['id']], ['category', 'sub']) }}">Tout <small>({{ $active_category['count'] }})</small></a>
            @foreach($active_category['children'] as $child)
                <a class="store-chip {{ ! empty($active_sub) && $active_sub['id'] === $child['id'] ? 'active' : '' }}" href="{{ $listing(['sub' => $child['id']], ['category', 'sub']) }}">{{ $child['name'] }} <small>({{ $child['count'] }})</small></a>
            @endforeach
        </div>
    @endif

    {{-- Brands that have products in the current view --}}
    @if(! empty($brands))
        <div class="chip-bar">
            <span class="chip-bar-label"><i class="fa fa-tag"></i> Marques</span>
            @foreach($brands as $brand)
                @php($brand_active = $filters['brand'] === $brand['id'])
                <a class="store-chip {{ $brand_active ? 'active' : '' }}" href="{{ $brand_active ? $listing([], ['brand']) : $listing(['brand' => $brand['id']]) }}">{{ $brand['name'] }} <small>({{ $brand['count'] }})</small></a>
            @endforeach
            @if($filters['brand'])
                <a class="store-chip clear" href="{{ $listing([], ['brand']) }}"><i class="fa fa-times"></i> Toutes les marques</a>
            @endif
        </div>
    @endif

    @if($products->count() === 0)
        <div class="text-center" style="padding:60px 0;">
            <i class="fa fa-box-open" style="font-size:60px;color:#c8d0da;"></i>
            <h3 style="color:#a0aab4;margin-top:16px;">Aucun produit disponible</h3>
            @if($has_filters)
                <a href="{{ route('ecom.dev.index', $subdomain) }}" class="btn btn-default" style="margin-top:12px;">Voir tous les produits</a>
            @endif
        </div>
    @else
        <div class="row">
            @foreach($products as $product)
                @php
                    $variation = $product->variations->first();
                    $price = $variation ? $variation->sell_price_inc_tax : 0;
                @endphp
                <div class="{{ $store['col_class'] }}">
                    <div class="product-card">
                        <a href="{{ route('ecom.dev.show', [$subdomain, $product->id]) }}" style="display:block;text-decoration:none;">
                            <div class="product-img">
                                @if($product->image)
                                    <img src="{{ asset('uploads/img/'.$product->image) }}" alt="{{ $product->name }}">
                                @else
                                    <div style="width:100%;height:200px;display:flex;align-items:center;justify-content:center;background:#f5f6fa;">
                                        <i class="fa fa-image no-img"></i>
                                    </div>
                                @endif
                            </div>
                        </a>
                        <div class="card-body">
                            @if($product->brand)
                                <a class="product-brand" href="{{ route('ecom.dev.index', ['subdomain' => $subdomain, 'brand' => $product->brand->id]) }}">{{ $product->brand->name }}</a>
                            @endif
                            <p class="product-name">
                                <a href="{{ route('ecom.dev.show', [$subdomain, $product->id]) }}" style="color:inherit;text-decoration:none;">
                                    {{ $product->name }}
                                </a>
                            </p>
                            <div class="product-price">{{ number_format($price, 2) }} DT</div>
                            @if($variation && $store['show_add_to_cart'])
                                <form action="{{ route('ecom.dev.addToCart', $subdomain) }}" method="POST">
                                    @csrf
                                    <input type="hidden" name="variation_id" value="{{ $variation->id }}">
                                    <input type="hidden" name="quantity" value="1">
                                    <button type="submit" class="btn btn-primary btn-sm btn-add">
                                        <i class="fa fa-cart-plus"></i> Ajouter
                                    </button>
                                </form>
                            @endif
                        </div>
                    </div>
                </div>
            @endforeach
        </div>

        <div class="text-center" style="margin-top:24px;">
            {{ $products->links() }}
        </div>
    @endif
</div>
@endsection
