<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><meta name="description" content="{{ __('homepage.page_description') }}"><title>@yield('page-title', 'Samass Market — '.__('homepage.page_title'))</title><link rel="preload" href="{{ asset('assets/fonts/inter/InterVariable.woff2') }}" as="font" type="font/woff2" crossorigin><link rel="stylesheet" href="{{ asset('assets/css/customer-typography.css') }}"><link rel="stylesheet" href="{{ asset('assets/css/homepage-reference.css') }}"><script src="{{ asset('assets/js/homepage-reference.js') }}" defer></script>@stack('styles')@stack('scripts')@stack('meta')</head>
<body class="samass-homepage samass-customer @yield('body-class')" data-locale="{{ app()->getLocale() }}">
<a class="hp-skip-link" href="#main-content">{{ __('homepage.skip_content') }}</a>
@include('auth.stage16.storefront.icons')
@include('auth.stage16.storefront.header')
    <div class="hp-page">@yield('content')</div>
@include('auth.stage16.storefront.footer')
</body></html>
