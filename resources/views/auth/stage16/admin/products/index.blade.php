@php $productReviewPage=true; $productReviewLanguageUrl=route('admin.products.index'); @endphp
@extends('auth.stage16.admin.layout')
@section('dashboard-title',__('adminpages.page_products'))
@section('dashboard-intro',__('draftproducts.admin_intro'))
@section('dashboard-content')
<section class="ds-card"><h2>{{ __('draftproducts.admin_title') }}</h2><p class="ds-note">{{ __('draftproducts.admin_disabled') }}</p><div class="ds-table-scroll" tabindex="0" role="region" aria-label="{{ __('draftproducts.admin_title') }}"><table class="ds-table"><thead><tr><th>{{ __('sellerstage19.product_name') }}</th><th>{{ __('draftproducts.store') }}</th><th>{{ __('draftproducts.owner') }}</th><th>{{ __('draftproducts.status') }}</th><th>{{ __('draftproducts.price') }}</th><th>{{ __('sellerstage19.recorded_quantity') }}</th></tr></thead><tbody>
@forelse($products as $product)<tr><td><a href="{{ route('admin.products.show',['id'=>$product['id']]) }}">{{ $product['name'] }} · #{{ $product['id'] }}</a></td><td>{{ $product['store_name'] }} · #{{ $product['store_id'] }}</td><td>{{ $product['client_id'] }}</td><td>@include('seller.stage19.partials.product-status',['statusValue'=>$product['status']])</td><td>{{ $product['price_fcfa']??'—' }} @if($product['price_fcfa']!==null)FCFA
@endif</td><td>{{ $product['stock_quantity'] }}</td></tr>
@empty<tr><td colspan="6">{{ __('draftproducts.no_products') }}</td></tr>
@endforelse</tbody></table></div><nav class="ds-table-footer" aria-label="{{ __('sellerstage19.product_pagination') }}">
@if($products->previousPageUrl())<a class="ds-button" href="{{ $products->previousPageUrl() }}">{{ __('sellerstage19.previous_page') }}</a>
@endif @if($products->nextPageUrl())<a class="ds-button" href="{{ $products->nextPageUrl() }}">{{ __('sellerstage19.next_page') }}</a>
@endif</nav></section>
@endsection
