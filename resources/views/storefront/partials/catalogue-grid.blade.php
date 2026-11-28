<div class="sm-results-toolbar"><div><h2>{{ $resultsTitle ?? __('storefront.all_products') }}</h2><p>{{ __('storefront.showing', ['from'=>$catalogue?->firstItem() ?? 0,'to'=>$catalogue?->lastItem() ?? 0,'total'=>$catalogue?->total() ?? 0]) }}</p></div><label class="sm-sort">{{ __('storefront.sort_page') }}<select data-sm-sort><option value="default">{{ __('storefront.original_order') }}</option><option value="price-asc">{{ __('storefront.price_asc') }}</option><option value="price-desc">{{ __('storefront.price_desc') }}</option><option value="name">{{ __('storefront.name') }}</option></select></label></div>
<div class="sm-product-grid" data-sm-grid>
    @forelse($catalogue ?? [] as $product)
        @include('storefront.partials.product-card')
    @empty
        <div class="sm-empty"><span>@include('homepage.icon',['name'=>'search'])</span><h2>{{ __('storefront.no_products') }}</h2><p>{{ __('storefront.try_category') }}</p><a class="sm-button" href="{{ route('boutique') }}">{{ __('storefront.all_products') }} @include('homepage.icon',['name'=>'arrow'])</a></div>
    @endforelse
</div>
@include('storefront.partials.pagination')
