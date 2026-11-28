@php($pageTitle=__('storefront.confirmation'))
@php($shoppingStep='confirmation')
@extends('storefront.layout')
@section('storefront-content')
<header class="sm-page-heading"><h1>{{ __('storefront.confirmation') }}</h1>@include('storefront.partials.shopping-steps')</header>
<section class="sm-confirmation-banner"><img src="{{ asset('assets/generated/banners/shopping-bags-blue-gold-cutout.png') }}" alt="" width="1536" height="1024"><div><h2>{{ __('storefront.no_order_confirmed') }}</h2><p>{{ __('storefront.no_order_created') }}</p><div><a class="sm-button" href="{{ route('boutique') }}">{{ __('storefront.continue_shopping') }} @include('auth.stage16.storefront.icon',['name'=>'arrow'])</a><button class="sm-button sm-button-outline" type="button" disabled>{{ __('storefront.order_details') }}</button></div></div></section>
<dl class="sm-order-meta">@foreach(['order_number','order_date','delivery_estimate','order_status'] as $field)<div><dt>{{ __('storefront.'.$field) }}</dt><dd>{{ __('storefront.unavailable') }}</dd></div>@endforeach</dl>
<div class="sm-shopping-layout"><div><section class="sm-panel"><h2>{{ __('storefront.delivery_information') }}</h2><p>{{ __('storefront.no_order_data') }}</p></section><section class="sm-panel sm-order-empty"><h2>{{ __('storefront.order_items') }}</h2><p>{{ __('storefront.no_order_data') }}</p></section></div><aside>@include('storefront.partials.shopping-summary',['summaryAction'=>__('storefront.order_details')])<section class="sm-panel"><h2>{{ __('storefront.payment_information') }}</h2><dl class="sm-detail-list">@foreach(['payment_method','transaction_reference','payment_status','amount_paid'] as $field)<div><dt>{{ __('storefront.'.$field) }}</dt><dd>{{ __('storefront.unavailable') }}</dd></div>@endforeach</dl><p class="sm-help">{{ __('storefront.no_payment_provider') }}</p></section></aside></div>
@include('storefront.partials.recommendations')
@endsection
