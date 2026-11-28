@php $productManagementPage=$draftsAvailable??false; @endphp
@extends('seller.stage19.layout')
@section('dashboard-title',__('sellerstage19.product_title'))
@section('dashboard-intro',__(($draftsAvailable??false)?'draftproducts.management_intro':'dashboardpages.read_only'))
@section('dashboard-content')
@if($draftsAvailable??false)
@include('seller.stage19.partials.draft-detail')
@else
<section class="ds-card ds-detail"><h2>{{ $product['name'] }}</h2><dl><div><dt>{{ __('sellerstage19.product_id') }}</dt><dd>{{ $product['id'] }}</dd></div><div><dt>{{ __('sellerstage19.product_name') }}</dt><dd>{{ $product['name'] }}</dd></div><div><dt>{{ __('sellerstage19.product_description') }}</dt><dd>{{ $product['description'] }}</dd></div><div><dt>{{ __('sellerstage19.recorded_quantity') }}</dt><dd>{{ $product['stock_quantity'] }}</dd></div></dl><p class="ds-note">{{ __('dashboardpages.fields_limited') }}</p><a class="ds-button" href="{{ route('seller.products.index') }}">← {{ __('sellerstage19.back_products') }}</a></section>
@endif
@endsection
