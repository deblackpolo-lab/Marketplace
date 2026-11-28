@php
    $sellerPage='products';
    $draftsAvailable=true;
    $draftEditor=true;
    $draftEditorLanguageUrl=$product?route('seller.products.edit',['id'=>$product['id']]):route('seller.products.create');
@endphp
@extends('seller.stage19.layout')
@section('dashboard-title',__($product?'draftproducts.edit':'draftproducts.create'))
@section('dashboard-intro',__('draftproducts.intro'))
@section('dashboard-heading-status')
<span class="dp-draft-status">@include('auth.stage16.storefront.icon',['name'=>'document']) {{ __('draftproducts.draft') }}</span>
@endsection
@section('dashboard-content')
@include('seller.stage19.partials.notices')
@if($product)
<nav class="dp-editor-navigation" aria-label="{{ __('draftproducts.manage_product') }}">
    <p>{{ __('draftproducts.related_help') }}</p>
    <div class="dp-actions">
        <a class="ds-button" href="{{ route('seller.products.show',['id'=>$product['id']]) }}#draft-images">@include('auth.stage16.storefront.icon',['name'=>'camera']) {{ __('draftproducts.manage_images') }}</a>
        <a class="ds-button" href="{{ route('seller.products.show',['id'=>$product['id']]) }}#draft-inventory">@include('auth.stage16.storefront.icon',['name'=>'box']) {{ __('draftproducts.manage_inventory') }}</a>
    </div>
</nav>
@endif
<section class="ds-card dp-editor-card"><form class="dp-form" method="post" action="{{ $product?route('seller.products.update',['id'=>$product['id']]):route('seller.products.store') }}">
@csrf
@if($product)<input type="hidden" name="revision" value="{{ old('revision',$product['revision']) }}">
@endif
<section class="dp-form-section" aria-labelledby="product-information-heading">
<div class="dp-section-heading"><h2 id="product-information-heading">{{ __('draftproducts.product_information') }}</h2><p>{{ __('draftproducts.names_help') }}</p></div>
<div class="dp-fields">
@foreach(['en','fr'] as $language)
<label class="dp-field" for="designation_{{ $language }}">{{ __('draftproducts.name_'.$language) }}<input id="designation_{{ $language }}" name="designation_{{ $language }}" value="{{ old('designation_'.$language,$product['designation_'.$language]??'') }}" maxlength="255" lang="{{ $language }}" required></label>
@endforeach</div>
</section>
<section class="dp-form-section" aria-labelledby="product-descriptions-heading">
<div class="dp-section-heading"><h2 id="product-descriptions-heading">{{ __('draftproducts.descriptions') }}</h2><p>{{ __('draftproducts.descriptions_help') }}</p></div>
<div class="dp-fields">
@foreach(['en','fr'] as $language)
<label class="dp-field" for="description_{{ $language }}">{{ __('draftproducts.description_'.$language) }}<textarea id="description_{{ $language }}" name="description_{{ $language }}" rows="5" maxlength="10000" lang="{{ $language }}">{{ old('description_'.$language,$product['description_'.$language]??'') }}</textarea></label>
@endforeach</div>
</section>
<section class="dp-form-section" aria-labelledby="product-pricing-heading">
<div class="dp-section-heading"><h2 id="product-pricing-heading">{{ __('draftproducts.category_pricing') }}</h2><p>{{ __('draftproducts.category_pricing_help') }}</p></div>
<div class="dp-fields"><label class="dp-field" for="categorie_id">{{ __('draftproducts.category') }}<select id="categorie_id" name="categorie_id" required><option value="">{{ __('draftproducts.choose_category') }}</option>
@foreach($categories as $category)<option value="{{ $category['id'] }}" @selected((string)old('categorie_id',$product['category_id']??'')===(string)$category['id'])>{{ $category['name'] }}</option>
@endforeach</select></label>
<label class="dp-field" for="price_fcfa">{{ __('draftproducts.price') }}<input id="price_fcfa" name="price_fcfa" type="text" inputmode="numeric" pattern="0|[1-9][0-9]{0,15}" maxlength="16" value="{{ old('price_fcfa',$product['price_fcfa']??'') }}" aria-describedby="price-help" required><small id="price-help">{{ __('draftproducts.price_help') }}</small></label></div>
</section>
<div class="dp-editor-footer">
    <p>@include('auth.stage16.storefront.icon',['name'=>'lock']) {{ __('draftproducts.save_help') }}</p>
    <div class="dp-actions"><a class="ds-button" href="{{ $product?route('seller.products.show',['id'=>$product['id']]):route('seller.products.index') }}">{{ __($product?'draftproducts.back_to_product':'draftproducts.back') }}</a><button class="ds-button ds-button-primary" type="submit">{{ __('draftproducts.save') }}</button></div>
</div>
</form></section>
@endsection
