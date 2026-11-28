@include('seller.stage19.partials.notices')
<div class="dp-product-context"><div><h2>{{ $product['name'] }}</h2><p>{{ __('draftproducts.product_reference',['id'=>$product['id']]) }}</p></div><div class="dp-actions">@include('seller.stage19.partials.product-status',['statusValue'=>$product['can_edit']?'Non publié':null])@if($product['can_edit'])<a class="ds-button ds-button-primary" href="{{ route('seller.products.edit',['id'=>$product['id']]) }}">{{ __('draftproducts.edit') }}</a>@endif</div></div>
<nav class="dp-product-tabs" aria-label="{{ __('draftproducts.product_navigation') }}" data-dp-tabs>
<a href="#draft-overview">@include('auth.stage16.storefront.icon',['name'=>'document']) {{ __('draftproducts.overview') }}</a>
<a href="#draft-images">@include('auth.stage16.storefront.icon',['name'=>'camera']) {{ __('draftproducts.images') }}</a>
<a href="#draft-inventory">@include('auth.stage16.storefront.icon',['name'=>'box']) {{ __('draftproducts.inventory') }}</a>
<a href="#draft-history">@include('auth.stage16.storefront.icon',['name'=>'calendar']) {{ __('draftproducts.history') }}</a>
</nav>
<section class="ds-card ds-detail dp-panel" id="draft-overview" data-dp-panel>
<div class="dp-panel-heading"><div><h2>{{ __('draftproducts.product_content') }}</h2></div></div>
<dl><div><dt>{{ __('draftproducts.publication') }}</dt><dd>@include('seller.stage19.partials.product-status',['statusValue'=>$product['can_edit']?'Non publié':null])</dd></div><div><dt>{{ __('draftproducts.price') }}</dt><dd>{{ $product['price_fcfa']??'—' }} @if($product['price_fcfa']!==null)FCFA @endif</dd></div><div><dt>{{ __('draftproducts.current_stock') }}</dt><dd>{{ $product['stock_quantity'] }}</dd></div>
@foreach(['en','fr'] as $language)
<div><dt>{{ __('draftproducts.name_'.$language) }}</dt><dd lang="{{ $language }}">{{ $product['designation_'.$language] }}</dd></div><div><dt>{{ __('draftproducts.description_'.$language) }}</dt><dd class="dp-detail-copy" lang="{{ $language }}">{{ $product['description_'.$language] }}</dd></div>
@endforeach
</dl></section>
@include('seller.stage19.partials.images')
@include('seller.stage19.partials.inventory')
@include('seller.stage19.partials.history',['historyPanel'=>true])
<a class="ds-button dp-back-link" href="{{ route('seller.products.index') }}">@include('auth.stage16.storefront.icon',['name'=>'chevron-left']) {{ __('draftproducts.back') }}</a>
