@php
    $recommendations = collect($produit ?? [])->concat($produito ?? [])->concat($produitoo ?? [])->unique('id')->sortBy('id')->take(5);
    $categories=collect($categorie ?? [])->keyBy('id');
@endphp
@if($recommendations->isNotEmpty())
<section class="sm-recommendations"><div class="sm-results-toolbar"><div><h2>{{ __('storefront.keep_exploring') }}</h2><p>{{ __('storefront.existing_recommendations') }}</p></div><a href="{{ route('boutique') }}">{{ __('storefront.all_products') }} @include('auth.stage16.storefront.icon',['name'=>'arrow'])</a></div><div class="sm-product-grid">@foreach($recommendations as $product)@include('storefront.partials.product-card')@endforeach</div></section>
@endif
