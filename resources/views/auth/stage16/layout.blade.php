@php($authMode = trim($__env->yieldContent('auth-mode')))
<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="referrer" content="no-referrer"><meta name="robots" content="noindex,nofollow"><title>@yield('title') | Samass Market</title><link rel="icon" href="{{ asset('assets/images/aa.ico') }}"><link rel="preload" href="{{ asset('assets/fonts/inter/InterVariable.woff2') }}" as="font" type="font/woff2" crossorigin><link rel="stylesheet" href="{{ asset('assets/css/customer-typography.css') }}"><link rel="stylesheet" href="{{ asset('assets/css/homepage-reference.css') }}"><link rel="stylesheet" href="{{ asset('assets/css/storefront-pages.css') }}"><script src="{{ asset('assets/js/storefront-pages.js') }}" defer></script></head>
<body class="samass-homepage samass-customer samass-storefront">
<a class="hp-skip-link" href="#main-content">{{ __('homepage.skip_content') }}</a>
@include('auth.stage16.storefront.icons')
@include('auth.stage16.storefront.header')
<main id="main-content" class="sm-page sm-auth-page">
    <nav class="sm-breadcrumb" aria-label="{{ __('storefront.breadcrumb') }}"><a href="{{ route('accueil') }}">@include('auth.stage16.storefront.icon',['name'=>'home']) {{ __('homepage.home') }}</a><span>/</span><span>{{ __('homepage.account') }}</span></nav>
    @if($authMode)
    <div class="sm-auth-heading"><span>@include('auth.stage16.storefront.icon',['name'=>'user'])</span><h1>{{ __('storefront.your_account') }}</h1><p>{{ __('storefront.account_description') }}</p></div>
    @endif
    <div class="{{ $authMode ? 'sm-auth-split' : 'sm-auth-compact' }}">
        @if($authMode)
        <aside class="sm-auth-art"><img src="{{ asset('assets/generated/banners/account-shopping-blue-gold.png') }}" alt="" width="1254" height="1254"><div><h2>{{ __('storefront.shop_smarter') }}</h2><p>{{ __('storefront.auth_intro') }}</p><ul><li>@include('auth.stage16.storefront.icon',['name'=>'bag']) {{ __('storefront.browse_catalogue') }}</li><li>@include('auth.stage16.storefront.icon',['name'=>'globe']) English / Français</li><li>@include('auth.stage16.storefront.icon',['name'=>'grid']) {{ __('homepage.fcfa_pricing') }}</li></ul></div></aside>
        @endif
        <section class="sm-auth-form" data-show-password="{{ __('storefront.show_password') }}" data-hide-password="{{ __('storefront.hide_password') }}">
            @if($authMode)
            <nav class="sm-auth-tabs" aria-label="{{ __('storefront.account_access') }}"><a href="{{ route('client') }}" @if($authMode==='login') aria-current="page" @endif>@include('auth.stage16.storefront.icon',['name'=>'user']) {{ __('authstage16.sign_in') }}</a><a href="{{ route('register') }}" @if($authMode==='register') aria-current="page" @endif>@include('auth.stage16.storefront.icon',['name'=>'user']) {{ __('authstage16.create_account') }}</a></nav>
            @endif
            @if($authMode==='login')<h2 class="sm-auth-title">{{ __('storefront.welcome_back_short') }}</h2><p class="sm-auth-intro">{{ __('storefront.login_help') }}</p>@elseif($authMode)<h2 class="sm-auth-title">@yield('title')</h2>@else<h1 class="sm-auth-title">@yield('title')</h1>@endif
            @if(config('auth.foundation_enabled') !== true)<p class="sm-notice">{{ __('storefront.account_unavailable') }}</p>@endif
            @if(session('status'))<div class="sm-status" role="status">{{ __(session('status')) }}</div>@endif
            @if(session('error'))<div class="sm-error" role="alert">{{ __(session('error')) }}</div>@endif
            @if($errors->any())<div class="sm-error" role="alert"><p>{{ __('authstage16.check_fields') }}</p><ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
            <fieldset class="sm-auth-disabled-container" @disabled(config('auth.foundation_enabled') !== true)>@yield('content')</fieldset>
        </section>
    </div>
    <div class="sm-facts"><span>@include('auth.stage16.storefront.icon',['name'=>'bag']) {{ __('homepage.illustrative_catalogue') }}</span><span>@include('auth.stage16.storefront.icon',['name'=>'globe']) English / Français</span><span>@include('auth.stage16.storefront.icon',['name'=>'grid']) {{ __('homepage.fcfa_pricing') }}</span><span>@include('auth.stage16.storefront.icon',['name'=>'shield']) {{ __('storefront.shopping_unavailable') }}</span></div>
</main>
@include('auth.stage16.storefront.footer')
</body></html>
