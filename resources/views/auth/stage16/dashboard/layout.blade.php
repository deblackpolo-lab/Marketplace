@php
    $isAdmin=($dashboardRole ?? 'seller')==='admin';
    $displayName=$isAdmin ? ($administrator->nom_user ?? __('dashboardpages.administrator')) : (auth('client')->user()?->prenom ?? __('dashboardpages.seller'));
@endphp
<!DOCTYPE html><html lang="{{ app()->getLocale() }}"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="noindex,nofollow"><meta name="referrer" content="no-referrer"><title>@yield('dashboard-title') | Samass Market</title><link rel="preload" href="{{ asset('assets/fonts/inter/InterVariable.woff2') }}" as="font" type="font/woff2" crossorigin><link rel="stylesheet" href="{{ asset('assets/css/customer-typography.css') }}"><link rel="stylesheet" href="{{ asset('assets/css/dashboard-pages.css') }}"><script src="{{ asset('assets/js/dashboard-pages.js') }}" defer></script></head>
<body class="sm-dashboard {{ $isAdmin ? 'sm-dashboard-admin' : 'sm-dashboard-seller' }} {{ !$isAdmin && !($dashboardMode ?? false) ? 'ds-management' : '' }}">
<a class="ds-skip" href="#main-content">{{ __('homepage.skip_content') }}</a>
@include('auth.stage16.storefront.icons')
<aside class="ds-sidebar" id="dashboard-navigation">
<a class="ds-brand" href="{{ route('accueil') }}"><img src="{{ asset('storage/Image_logo/samass-demo-v1/samass-market-logo.png') }}" alt="Samass Market" width="1600" height="600"><small>{{ __('dashboardpages.marketplace') }}</small></a>
<div class="ds-identity"><span class="ds-avatar">@include('auth.stage16.storefront.icon',['name'=>$isAdmin?'user':'shop'])</span><div><strong>{{ $displayName }}</strong><small>{{ __('dashboardpages.'.($isAdmin?'admin_account':'seller_account')) }}</small><span class="ds-neutral-badge">{{ __('dashboardpages.private_access') }}</span></div></div>
<nav aria-label="{{ __('dashboardpages.navigation') }}">
@if($isAdmin)
    @foreach(['main'=>['dashboard'=>'grid','overview'=>'chart'],'marketplace_group'=>['sellers'=>'shop','customers'=>'user','products'=>'box','orders'=>'cart','reviews'=>'star','reports'=>'chart'],'operations'=>['categories'=>'grid','promotions'=>'tag','banners'=>'camera','content'=>'document'],'finance'=>['transactions'=>'credit-card','payouts'=>'credit-card','commissions'=>'chart','invoices'=>'document'],'system'=>['settings'=>'settings','roles'=>'user','audit'=>'document','backup'=>'drive']] as $group=>$links)
    <p class="ds-nav-group">{{ __('dashboardpages.'.$group) }}</p>
    @foreach($links as $key=>$icon)
        @if($key==='dashboard')<a href="{{ route('auth.admin-status') }}" aria-current="page">@include('auth.stage16.storefront.icon',['name'=>$icon]) {{ __('dashboardpages.'.$key) }}</a>
        @else<button type="button" disabled title="{{ __('storefront.feature_unavailable') }}">@include('auth.stage16.storefront.icon',['name'=>$icon]) {{ __('dashboardpages.'.$key) }}</button>@endif
    @endforeach @endforeach
@else
    <a href="{{ route('seller.products.index',['view'=>'dashboard']) }}" @if($dashboardMode ?? false) aria-current="page" @endif>@include('auth.stage16.storefront.icon',['name'=>'home']) {{ __('storefront.dashboard') }}</a>
    <a href="{{ route('seller.products.index') }}" @unless($dashboardMode ?? false) aria-current="page" @endunless>@include('auth.stage16.storefront.icon',['name'=>'box']) {{ __('storefront.products') }}</a>
    <a href="{{ route('seller.products.index') }}#seller-orders">@include('auth.stage16.storefront.icon',['name'=>'cart']) {{ __('dashboardpages.orders') }}</a>
    @foreach(['sales_earnings'=>'chart','promotions'=>'tag','reviews'=>'star'] as $key=>$icon)<button type="button" disabled title="{{ __('storefront.feature_unavailable') }}">@include('auth.stage16.storefront.icon',['name'=>$icon]) {{ __('dashboardpages.'.$key) }}</button>@endforeach
    <a href="{{ route('seller.profile.show') }}">@include('auth.stage16.storefront.icon',['name'=>'shop']) {{ __('dashboardpages.my_store') }}</a>
    @foreach(['reports'=>'chart','payouts'=>'credit-card'] as $key=>$icon)<button type="button" disabled title="{{ __('storefront.feature_unavailable') }}">@include('auth.stage16.storefront.icon',['name'=>$icon]) {{ __('dashboardpages.'.$key) }}</button>@endforeach
    <a href="{{ route('seller.profile.show') }}">@include('auth.stage16.storefront.icon',['name'=>'settings']) {{ __('dashboardpages.settings') }}</a>
@endif
</nav>
<div class="ds-sidebar-end">@unless($isAdmin)<strong>{{ __('dashboardpages.need_help') }}</strong><p>{{ __('dashboardpages.help_description') }}</p><a class="ds-button ds-button-light" href="{{ route('contact-us') }}">{{ __('dashboardpages.contact_support') }} →</a>@endunless<form method="post" action="{{ route($isAdmin?'Deconnexion':'Deconnexion_client') }}">@csrf<button type="submit" class="ds-logout">@include('auth.stage16.storefront.icon',['name'=>'logout']) {{ __('authstage16.sign_out') }}</button></form></div>
</aside>
<div class="ds-workspace">
<header class="ds-topbar"><button type="button" class="ds-menu" data-dashboard-menu aria-controls="dashboard-navigation" aria-expanded="false" aria-label="{{ __('dashboardpages.toggle_menu') }}">@include('auth.stage16.storefront.icon',['name'=>'menu'])</button><div class="ds-header-search">@include('auth.stage16.storefront.icon',['name'=>'search'])<input type="search" disabled aria-label="{{ __('dashboardpages.dashboard_search') }}" placeholder="{{ __('dashboardpages.search_unavailable') }}"></div><div class="ds-topbar-end"><button type="button" disabled aria-label="{{ __('storefront.notifications') }}">@include('auth.stage16.storefront.icon',['name'=>'bell'])</button><a href="{{ route('contact-us') }}" aria-label="{{ __('storefront.support') }}">@include('auth.stage16.storefront.icon',['name'=>'mail'])</a><div class="ds-topbar-name"><span class="ds-avatar">@include('auth.stage16.storefront.icon',['name'=>'user'])</span><span><strong>{{ $displayName }}</strong><small>{{ __('dashboardpages.'.($isAdmin?'admin_account':'seller_account')) }}</small></span></div></div></header>
<main id="main-content" class="ds-main"><div class="ds-page-heading"><div><h1>@yield('dashboard-title')</h1><p>@yield('dashboard-intro')</p></div><div class="ds-heading-actions"><button class="ds-button" type="button" disabled>@include('auth.stage16.storefront.icon',['name'=>'calendar']) {{ __('dashboardpages.last_days') }}</button>@unless($isAdmin)<button class="ds-button ds-button-primary" type="button" disabled>+ {{ __('dashboardpages.add_product') }}</button>@endunless</div></div>
@yield('dashboard-content')
<footer class="ds-footer"><span>Samass Market · {{ __('dashboardpages.read_only') }}</span><nav aria-label="{{ __('homepage.strip_languages') }}"><a href="{{ LaravelLocalization::getLocalizedURL('en', null, [], true) }}" lang="en">English</a><a href="{{ LaravelLocalization::getLocalizedURL('fr', null, [], true) }}" lang="fr">Français</a><a href="{{ route('accueil') }}">{{ __('authstage16.back_storefront') }}</a></nav></footer>
</main></div>
</body></html>
