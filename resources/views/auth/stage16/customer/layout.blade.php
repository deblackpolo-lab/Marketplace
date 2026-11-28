@extends('auth.stage16.storefront.shell')
@section('body-class','samass-storefront')
@section('page-title',($accountTitle ?? __('storefront.dashboard')).' | Samass Market')
@push('meta')<meta name="robots" content="noindex,nofollow"><meta name="referrer" content="no-referrer">@endpush
@push('styles')<link rel="stylesheet" href="{{ asset('assets/css/storefront-pages.css') }}">@endpush
@push('styles')<link rel="stylesheet" href="{{ asset('assets/css/customer-account-pages.css') }}">@endpush
@push('scripts')<script src="{{ asset('assets/js/storefront-pages.js') }}" defer></script>@endpush
@section('content')
<main id="main-content" class="sm-page sm-account-page">
    <div class="sm-account-layout">
        @include('auth.stage16.customer.sidebar')
        <div class="sm-account-content">@yield('account-content')</div>
    </div>
</main>
@endsection
