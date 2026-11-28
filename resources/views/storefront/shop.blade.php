@php
    $shop = collect($bou)->firstWhere('id',(int)$fouid);
    $pageTitle = $shop->nom;
    $catalogue = $prod;
    $categories = collect();
    $resultsTitle = __('storefront.products_from',['shop'=>$shop->nom]);
@endphp
@extends('storefront.layout')
@section('storefront-content')
<section class="sm-shop-hero"><img src="{{ asset('assets/generated/banners/catalogue-merchandise-blue-gold.png') }}" alt="" width="2172" height="724"><div><h1>{{ $shop->nom }}</h1><p>{{ __('storefront.shop_description') }}</p></div></section>
<section class="sm-shop-identity"><img src="{{ filled($shop->photo) ? asset('storage/'.ltrim($shop->photo,'/')) : asset('assets/images/storefront-placeholder.svg') }}" alt="" width="1200" height="600"><div><h2>{{ $shop->nom }}</h2><p>{{ __('storefront.demonstration_shop') }} · {{ __('homepage.product_count',['count'=>$prod->total()]) }}</p></div><button class="sm-button sm-button-outline" type="button" disabled>{{ __('storefront.follow_unavailable') }}</button></section>
<div class="sm-catalogue-layout sm-shop-layout"><aside class="sm-filter-panel"><h2>{{ __('storefront.shop_menu') }}</h2><a class="sm-sidebar-current" href="{{ route('articles-par-boutique',['id'=>$fouid]) }}">@include('homepage.icon',['name'=>'grid']) {{ __('storefront.all_products') }} ({{ $prod->total() }})</a><h2>{{ __('storefront.other_shops') }}</h2>@foreach($bou as $other)<a href="{{ route('articles-par-boutique',['id'=>$other->id]) }}">@include('homepage.icon',['name'=>'shop']) {{ $other->nom }}</a>@endforeach<div class="sm-shop-info"><h2>{{ __('storefront.shop_info') }}</h2><p>{{ __('storefront.demonstration_shop') }}</p><p>{{ __('storefront.no_review_data') }}</p></div></aside><section class="sm-results">@include('storefront.partials.catalogue-grid')</section></div>
<div class="sm-two-panels"><section class="sm-panel"><h2>{{ __('storefront.about_shop',['shop'=>$shop->nom]) }}</h2><p>{{ __('storefront.shop_description') }}</p></section><section class="sm-panel"><h2>{{ __('storefront.shop_policies') }}</h2><p>{{ __('storefront.policies_unavailable') }}</p></section></div>
<section class="sm-panel sm-reviews"><h2>{{ __('storefront.customer_reviews') }}</h2><p>{{ __('storefront.no_review_data') }}</p></section>
@include('storefront.partials.catalogue-close')
@endsection
