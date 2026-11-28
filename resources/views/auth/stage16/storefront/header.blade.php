@php($isHomepage = request()->routeIs('accueil') && !request()->route('storefront_page'))
    <header class="hp-header">
        <div class="hp-top-strip"><div class="hp-container hp-top-strip-inner"><span>@include('auth.stage16.storefront.icon', ['name' => 'bag']) {{ __('homepage.strip_catalogue') }}</span><span>@include('auth.stage16.storefront.icon', ['name' => 'globe']) {{ __('homepage.strip_languages') }}</span><span>@include('auth.stage16.storefront.icon', ['name' => 'grid']) {{ __('homepage.strip_categories') }}</span></div></div>
        <div class="hp-container">
        <div class="hp-header-main">
            <a class="hp-logo" href="{{ route('accueil') }}"><img src="{{ filled($info_logo ?? '') ? asset('storage/'.ltrim($info_logo, '/')) : asset('storage/Image_logo/samass-demo-v1/samass-market-logo.png') }}" alt="Samass Market" width="1600" height="600"></a>
            <form class="hp-header-search" action="{{ route('searchPost') }}" method="post" role="search">@csrf<label class="hp-sr-only" for="header-search">{{ __('homepage.search') }}</label><input id="header-search" type="search" name="rech" placeholder="{{ __('homepage.search_placeholder') }}" required maxlength="150"><button type="submit" aria-label="{{ __('homepage.search') }}">@include('auth.stage16.storefront.icon', ['name' => 'search'])</button></form>
            <nav class="hp-header-actions" aria-label="{{ __('homepage.quick_links') }}">
                @if(config('auth.foundation_enabled') === true || !$isHomepage)<a href="{{ route('client') }}">@include('auth.stage16.storefront.icon', ['name' => 'user'])<span>{{ __('homepage.account') }}</span></a>@else<span class="hp-account-unavailable" aria-disabled="true" title="{{ __('homepage.account_unavailable') }}">@include('auth.stage16.storefront.icon', ['name' => 'user'])<span>{{ __('homepage.account') }}</span></span>@endif
                <a href="{{ $isHomepage ? '#shops' : route('storefront.shops') }}">@include('auth.stage16.storefront.icon', ['name' => 'shop'])<span>{{ __('homepage.shops') }}</span></a><a href="{{ $isHomepage ? route('boutique') : route('storefront.cart') }}">@include('auth.stage16.storefront.icon', ['name' => $isHomepage ? 'bag' : 'cart'])<span>{{ $isHomepage ? __('homepage.shop') : __('storefront.cart') }}</span></a>
            </nav>
        </div>
        <nav class="hp-main-nav" aria-label="{{ __('homepage.main_navigation') }}"><a class="hp-category-button" href="{{ $isHomepage ? '#categories' : route('boutique') }}">@include('auth.stage16.storefront.icon', ['name' => 'menu']) {{ __('homepage.all_categories') }}</a><a @if($isHomepage) class="hp-current" aria-current="page" @endif href="{{ route('accueil') }}">{{ __('homepage.home') }}</a><a href="{{ route('boutique') }}">{{ __('homepage.shop') }}</a><a href="{{ $isHomepage ? '#catalogue' : route('boutique') }}">{{ __('homepage.explore') }}</a><a href="{{ $isHomepage ? '#shops' : route('storefront.shops') }}">{{ __('homepage.shops') }}</a><a href="{{ route('contact-us') }}">{{ __('homepage.contact') }}</a>@hasSection('hide-locale')
@else
<div class="hp-language-links"><a href="{{ LaravelLocalization::getLocalizedURL('en', null, [], true) }}" lang="en" @if(app()->getLocale() === 'en') aria-current="true" @endif>EN</a><span>/</span><a href="{{ LaravelLocalization::getLocalizedURL('fr', null, [], true) }}" lang="fr" @if(app()->getLocale() === 'fr') aria-current="true" @endif>FR</a></div>
@endif</nav>
        </div>
    </header>
