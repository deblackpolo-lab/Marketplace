@php
    $categories = collect($cat ?? [])->whereBetween('id', [10001, 10022])->keyBy('id');
    $catalogue = $prod ?? $rechprod ?? null;
    $activeCategory = isset($categ) ? $categories->get($categ) : null;
    $pageTitle = $activeCategory?->libelle ?? (filled($rech ?? '') ? __('storefront.search_results', ['query'=>$rech]) : __('storefront.all_products'));
@endphp
@extends('storefront.layout')
@section('storefront-content')
<section class="sm-banner sm-banner-catalogue"><img src="{{ asset('assets/generated/banners/catalogue-merchandise-blue-gold.png') }}" alt="" width="2172" height="724"><div><span class="sm-gold-rule"></span><h1>{{ $pageTitle }}</h1><p>{{ __('storefront.catalogue_description') }}</p></div></section>
<div class="sm-chips"><a @if(!$activeCategory) aria-current="page" @endif href="{{ route('boutique') }}">{{ __('storefront.all_products') }}</a>@foreach(collect([10008,10022,10011,10020,10004])->map(fn($id)=>$categories->get($id))->filter() as $category)<a href="{{ route('articles-par-categorie2',['id'=>$category->id]) }}" @if($activeCategory?->id===$category->id) aria-current="page" @endif>{{ $category->libelle }}</a>@endforeach</div>
<div class="sm-catalogue-layout">
    <aside class="sm-filter-panel"><details open><summary>{{ __('homepage.categories') }}</summary><nav>@foreach($categories as $category)<a href="{{ route('articles-par-categorie2',['id'=>$category->id]) }}" @if($activeCategory?->id===$category->id) aria-current="page" @endif><span class="sm-filter-box" aria-hidden="true"></span>{{ $category->libelle }}</a>@endforeach</nav></details><details open><summary>{{ __('storefront.price_range') }}</summary><fieldset disabled><div class="sm-price-inputs"><label>{{ __('storefront.from') }}<input type="number" placeholder="—" aria-label="{{ __('storefront.price_from') }}"></label><label>{{ __('storefront.to') }}<input type="number" placeholder="—" aria-label="{{ __('storefront.price_to') }}"></label></div></fieldset><p class="sm-help">{{ __('storefront.price_filter_unavailable') }}</p></details><details><summary>{{ __('storefront.ratings') }}</summary><p class="sm-help">{{ __('storefront.no_review_data') }}</p></details><a class="sm-button" href="{{ route('boutique') }}">{{ __('storefront.reset_filters') }}</a></aside>
    <section class="sm-results" aria-label="{{ __('storefront.products') }}">
        @if($catalogue)@include('storefront.partials.catalogue-grid')
        @elseif(($catc ?? 0)>0)<h2>{{ __('homepage.categories') }}</h2><div class="sm-chips">@foreach($categorie as $category)<a href="{{ route('articles-par-categorie2',['id'=>$category->id]) }}">{{ $category->libelle }}</a>@endforeach</div>
        @elseif(($fouc ?? 0)>0)<h2>{{ __('homepage.shops') }}</h2><div class="sm-shop-grid">@foreach($fou as $shop)@include('storefront.partials.shop-card',['shopIndex'=>$loop->index])@endforeach</div>
        @else<div class="sm-empty"><h2>{{ __('storefront.no_products') }}</h2><p>{{ __('storefront.try_category') }}</p></div>@endif
    </section>
</div>
@include('storefront.partials.catalogue-close')
@endsection
