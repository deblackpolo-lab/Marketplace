@php($pageTitle = __('homepage.meet_shops'))
@extends('storefront.layout')
@section('storefront-content')
<section class="sm-banner sm-banner-shops"><img src="{{ asset('assets/generated/banners/shops-directory-blue-gold.png') }}" alt="" width="2172" height="724"><div><h1>{{ __('homepage.meet_shops') }}</h1><p>{{ __('storefront.shops_description') }}</p></div></section>
<form class="sm-shop-search" data-shop-search role="search"><label class="hp-sr-only" for="shop-search">{{ __('storefront.search_shops') }}</label><div>@include('homepage.icon',['name'=>'search'])<input id="shop-search" type="search" placeholder="{{ __('storefront.search_shops') }}" autocomplete="off"></div><button class="sm-button" type="submit">@include('homepage.icon',['name'=>'search']) {{ __('homepage.search') }}</button></form>
<div class="sm-results-toolbar"><div><h2>{{ __('storefront.all_shops') }}</h2><p data-shop-count aria-live="polite">{{ __('homepage.demo_shop_count',['count'=>count($fou)]) }}</p></div><label class="sm-sort">{{ __('storefront.sort_by') }}<select data-shop-sort><option value="original">{{ __('storefront.original_order') }}</option><option value="name">{{ __('storefront.name') }}</option></select></label></div>
<div class="sm-shop-grid" data-shop-grid>@foreach($fou as $shop)@include('storefront.partials.shop-card',['shopIndex'=>$loop->index])@endforeach</div>
<p class="sm-empty" data-shop-empty hidden>{{ __('storefront.no_shops') }}</p>
@include('storefront.partials.catalogue-close')
@endsection
