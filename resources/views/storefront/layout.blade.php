@extends('homepage.layout')
@section('body-class', 'samass-storefront')
@section('page-title', ($pageTitle ?? __('storefront.all_products')).' | Samass Market')
@push('styles')<link rel="stylesheet" href="{{ asset('assets/css/storefront-pages.css') }}">@endpush
@push('scripts')<script src="{{ asset('assets/js/storefront-pages.js') }}" defer></script>@endpush
@section('content')
<main id="main-content" class="sm-page">
    <nav class="sm-breadcrumb" aria-label="{{ __('storefront.breadcrumb') }}"><a href="{{ route('accueil') }}">@include('homepage.icon', ['name'=>'home']) {{ __('homepage.home') }}</a><span aria-hidden="true">/</span><span>{{ $pageTitle ?? __('storefront.all_products') }}</span></nav>
    @yield('storefront-content')
</main>
@endsection
