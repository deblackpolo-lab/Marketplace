@php $productReviewPage=true; $productReviewLanguageUrl=route('admin.products.show',['id'=>$product['id']]); @endphp
@extends('auth.stage16.admin.layout')
@section('dashboard-title',__('draftproducts.admin_title'))
@section('dashboard-intro',__('draftproducts.admin_intro'))
@section('dashboard-content')
<div class="dp-readonly-note">@include('auth.stage16.storefront.icon',['name'=>'lock'])<p>{{ __('draftproducts.read_only_help') }}</p><span class="dp-state dp-state-read_only">{{ __('draftproducts.read_only') }}</span></div>
<div class="dp-review-grid">
<section class="ds-card dp-panel"><div class="dp-panel-heading"><div><h2>{{ __('draftproducts.product_content') }}</h2><p>{{ __('draftproducts.product_reference',['id'=>$product['id']]) }}</p></div>@include('seller.stage19.partials.product-status',['statusValue'=>$product['etat_pub']])</div>
<dl class="dp-review-facts"><div><dt>{{ __('draftproducts.category') }}</dt><dd>{{ $product['category_name']??(isset($product['categorie_id'])?__('draftproducts.category_reference',['id'=>$product['categorie_id']]):__('draftproducts.not_available')) }}</dd></div><div><dt>{{ __('draftproducts.price') }}</dt><dd>{{ $product['price_fcfa']??'—' }} @if($product['price_fcfa']!==null)FCFA @endif</dd></div><div><dt>{{ __('draftproducts.current_stock') }}</dt><dd>{{ $product['stock_quantity'] }}</dd></div></dl>
<div class="dp-bilingual-content">@foreach(['en','fr'] as $language)<section><h3>{{ __('draftproducts.name_'.$language) }}</h3><p lang="{{ $language }}"><strong>{{ $product['designation_'.$language] }}</strong></p><h3>{{ __('draftproducts.description_'.$language) }}</h3><p class="dp-detail-copy" lang="{{ $language }}">{{ $product['description_'.$language] }}</p></section>@endforeach</div>
</section>
<section class="ds-card dp-panel"><div class="dp-panel-heading"><div><h2>{{ __('draftproducts.store_details') }}</h2></div>@include('auth.stage16.storefront.icon',['name'=>'shop'])</div><h3 class="dp-store-name">{{ $owner['store_name'] }}</h3><dl class="dp-review-facts"><div><dt>{{ __('draftproducts.store') }}</dt><dd>#{{ $owner['id'] }}</dd></div><div><dt>{{ __('draftproducts.owner') }}</dt><dd>{{ __('draftproducts.account_reference',['id'=>$owner['client_id']]) }}</dd></div></dl></section>
</div>
<section class="ds-card dp-panel"><div class="dp-panel-heading"><div><h2>{{ __('draftproducts.image_review') }}</h2><p>{{ __('draftproducts.review_images_help') }}</p></div></div><div class="dp-media-grid">
@forelse($images as $image)<figure class="dp-media-item"><a class="dp-media-preview" href="{{ route('admin.products.images.show',['id'=>$product['id'],'media'=>$image['id']]) }}"><img src="{{ route('admin.products.images.show',['id'=>$product['id'],'media'=>$image['id']]) }}" alt="{{ $product['designation_'.app()->getLocale()] }} — {{ __('draftproducts.image_number',['number'=>$loop->iteration]) }}" width="{{ $image['width'] }}" height="{{ $image['height'] }}"></a><figcaption><strong>{{ __('draftproducts.image_number',['number'=>$loop->iteration]) }}</strong><small>{{ __('draftproducts.image_dimensions',['width'=>$image['width'],'height'=>$image['height']]) }}</small></figcaption></figure>@empty<p class="dp-empty-state">{{ __('draftproducts.no_images') }}</p>@endforelse
</div></section>
@include('seller.stage19.partials.history')
<a class="ds-button" href="{{ route('admin.products.index') }}">@include('auth.stage16.storefront.icon',['name'=>'chevron-left']) {{ __('draftproducts.back') }}</a>
@endsection
