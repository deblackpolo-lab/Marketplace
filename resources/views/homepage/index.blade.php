@extends('homepage.layout')
@php
    $homeProducts = collect($produit)->concat($produito)->concat($produitoo)->unique('id')->sortByDesc('id')->values();
    $homeCategories = collect($categorie)->values();
    $homeShops = collect($fou)->values();
    $categoryById = $homeCategories->keyBy('id');
    $categoryIcons = [
        10001 => 'badge-check', 10002 => 'plug', 10003 => 'mouse', 10004 => 'laptop',
        10005 => 'bike', 10006 => 'plug', 10007 => 'appliance', 10008 => 'monitor',
        10009 => 'gamepad', 10010 => 'watch', 10011 => 'home', 10012 => 'wifi',
        10013 => 'camera', 10014 => 'battery', 10015 => 'shield', 10016 => 'sewing',
        10017 => 'solar', 10018 => 'sun', 10019 => 'drive', 10020 => 'phone',
        10021 => 'tv', 10022 => 'shirt',
    ];
    $productsById = $homeProducts->keyBy('id');
    // Extra accessories remain honest curated picks; database categories stay unchanged.
    $rowSelections = [
        ['id' => 10008, 'title' => 'row_electronics', 'products' => [10008, 10028, 10053, 10039, 10060]],
        ['id' => 10022, 'title' => 'row_fashion', 'products' => [10072, 10012, 10030, 10005, 10079]],
        ['id' => 10011, 'title' => 'row_home', 'products' => [10090, 10047, 10023, 10033, 10017]],
        ['id' => 10020, 'title' => 'row_tablets', 'products' => [10013, 10034, 10083, 10097, 10098]],
    ];
    $homeProductRows = collect($rowSelections)->filter(fn ($row) => $categoryById->has($row['id']))
        ->map(fn ($row) => [
            'key' => (string) $row['id'], 'category' => $categoryById->get($row['id']), 'title' => __('homepage.'.$row['title']),
            'url' => route('articles-par-categorie2', ['id' => $row['id']]), 'linkLabel' => __('homepage.view_category'),
            'products' => collect($row['products'])->map(fn ($id) => $productsById->get($id))->filter()->values(),
        ])->filter(fn ($row) => $row['products']->isNotEmpty());
    $selectedIds = $homeProductRows->flatMap(fn ($row) => $row['products']->pluck('id'))->map(fn ($id) => (int) $id)->all();
    $discoveryPool = $homeProducts->reject(fn ($product) => in_array((int) $product->id, $selectedIds, true))->sortBy('id')->values();
    $discoveryRows = collect([
        ['key' => 'featured-finds', 'title' => 'featured_finds', 'products' => $discoveryPool->take(5)],
        ['key' => 'more-to-explore', 'title' => 'more_to_explore', 'products' => $discoveryPool->slice(5, 5)->values()],
    ])->map(fn ($row) => [...$row, 'category' => null, 'headingLevel' => 2, 'title' => __('homepage.'.$row['title']), 'url' => route('boutique'), 'linkLabel' => __('homepage.explore_all')]);
    $featuredOrder = [10008, 10022, 10011, 10020, 10004, 10014, 10007, 10017];
    $homeCategoryRail = collect($featuredOrder)->map(fn ($id) => $categoryById->get($id))->filter()
        ->concat($homeCategories->reject(fn ($category) => in_array((int) $category->id, $featuredOrder, true)));
    $categoryUrl = fn ($id) => $categoryById->has($id) ? route('articles-par-categorie2', ['id' => $id]) : route('boutique');
    $heroActions = [
        ['label' => __('homepage.shop_now'), 'url' => route('boutique')],
        ['label' => __('homepage.hero_audio_action'), 'url' => $categoryUrl(10010)],
        ['label' => __('homepage.hero_fashion_action'), 'url' => $categoryUrl(10022)],
    ];
    $homeImage = fn ($path) => filled($path) ? asset('storage/'.ltrim($path, '/')) : asset('assets/images/storefront-placeholder.svg');
@endphp
@section('content')
<main id="main-content" class="hp-main">
    <section class="hp-hero hp-hero-carousel" aria-roledescription="{{ __('homepage.carousel_role') }}" aria-label="{{ __('homepage.hero_collections') }}" data-hero-carousel data-autoplay-interval="4000">
        <div class="hp-hero-controls" aria-label="{{ __('homepage.hero_controls') }}" hidden>
            <button class="hp-hero-rotation" type="button" data-hero-rotation data-label-pause="{{ __('homepage.pause_slides') }}" data-label-play="{{ __('homepage.resume_slides') }}" data-text-pause="{{ __('homepage.pause') }}" data-text-play="{{ __('homepage.resume') }}" aria-label="{{ __('homepage.pause_slides') }}"><span data-rotation-label>{{ __('homepage.pause') }}</span></button>
            <button class="hp-hero-previous" type="button" data-hero-direction="-1" aria-label="{{ __('homepage.previous_slide') }}" aria-controls="hero-slides">@include('homepage.icon', ['name' => 'chevron-left'])</button>
            <div class="hp-hero-dots" role="group" aria-label="{{ __('homepage.choose_slide') }}">
                @foreach(['shop_now', 'hero_audio_action', 'hero_fashion_action'] as $slideName)
                    <button type="button" data-hero-dot="{{ $loop->index }}" aria-label="{{ __('homepage.show_slide', ['name' => __('homepage.'.$slideName)]) }}" aria-controls="hero-slide-{{ $loop->index + 1 }}"@if($loop->first) aria-current="true" aria-disabled="true"@endif><span aria-hidden="true"></span></button>
                @endforeach
            </div>
            <button class="hp-hero-next" type="button" data-hero-direction="1" aria-label="{{ __('homepage.next_slide') }}" aria-controls="hero-slides">@include('homepage.icon', ['name' => 'chevron-right'])</button>
        </div>
        <div class="hp-hero-slides" id="hero-slides" aria-live="off" aria-atomic="false">
        <div class="hp-hero-slide hp-hero-slide-marketplace is-active" id="hero-slide-1" role="group" aria-roledescription="{{ __('homepage.slide_role') }}" aria-label="{{ __('homepage.shop_now') }}" data-hero-slide>
        <picture class="hp-hero-art">
            <source media="(max-width: 760px)" srcset="{{ asset('assets/images/homepage/optimized/hero-main-mobile.webp') }}" type="image/webp">
            <source srcset="{{ asset('assets/images/homepage/optimized/hero-main-desktop.webp') }}" type="image/webp">
            <img src="{{ asset('assets/images/homepage/hero/hero-main-desktop.png') }}" width="2400" height="1120" alt="{{ __('homepage.hero_art') }}" fetchpriority="high">
        </picture>
        </div>
        @foreach([
            ['key' => 'audio', 'image' => 'hero-slide-02-desktop.png', 'category' => 10010],
            ['key' => 'fashion', 'image' => 'hero-slide-03-desktop.png', 'category' => 10022],
        ] as $campaign)
        <div class="hp-hero-slide hp-hero-slide-{{ $campaign['key'] }}" id="hero-slide-{{ $loop->index + 2 }}" role="group" aria-roledescription="{{ __('homepage.slide_role') }}" aria-label="{{ __('homepage.hero_'.$campaign['key'].'_action') }}" aria-hidden="true" inert data-hero-slide>
            <picture class="hp-hero-art"><img src="{{ asset('assets/images/homepage/hero/'.$campaign['image']) }}" width="1836" height="857" alt="{{ __('homepage.hero_'.$campaign['key'].'_art') }}" loading="eager"></picture>
        </div>
        @endforeach
        </div>
        <div class="hp-hero-copy">
            <span class="hp-gold-rule" aria-hidden="true"></span>
            <h1 id="hero-title">{{ __('homepage.hero_line_one') }}<br>{{ __('homepage.hero_line_two') }}<br><span>Samass Market</span></h1>
            <p>{{ __('homepage.hero_description') }}</p>
            <div class="hp-hero-actions">
                <a class="hp-primary-button hp-hero-action is-current" href="{{ $heroActions[0]['url'] }}" data-hero-link data-hero-action="0" data-hero-actions="{{ json_encode($heroActions, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) }}"><span data-hero-action-label>{{ $heroActions[0]['label'] }}</span> @include('homepage.icon', ['name' => 'arrow'])</a>
            </div>
            <div class="hp-hero-facts">
                <span>@include('homepage.icon', ['name' => 'bag']) {{ __('homepage.product_count', ['count' => $homeProducts->count()]) }}</span>
                <span>@include('homepage.icon', ['name' => 'grid']) {{ __('homepage.category_count', ['count' => $homeCategories->count()]) }}</span>
                <span>@include('homepage.icon', ['name' => 'globe']) EN / FR</span>
            </div>
        </div>
        <div class="hp-hero-badge"><span>{{ __('homepage.demo_catalogue') }}</span><strong>{{ $homeProducts->count() }}</strong><span>{{ __('homepage.products') }}</span></div>
    </section>
    <section id="categories" class="hp-categories" aria-label="{{ __('homepage.categories') }}">
        <div class="hp-category-rail">
            @foreach($homeCategoryRail as $category)
                <a class="hp-category" href="{{ route('articles-par-categorie2', ['id' => $category->id]) }}"><span class="hp-category-picture">@include('homepage.icon', ['name' => $categoryIcons[(int) $category->id] ?? 'grid'])</span><span class="hp-category-name">{{ $category->libelle }}</span></a>
            @endforeach
        </div>
        <details class="hp-category-directory">
            <summary class="hp-category hp-all-categories"><span class="hp-category-picture">@include('homepage.icon', ['name' => 'grid'])</span><span class="hp-category-name">{{ __('homepage.view_all') }}</span></summary>
            <div class="hp-category-menu"><strong>{{ __('homepage.category_count', ['count' => $homeCategories->count()]) }}</strong>@foreach($homeCategories as $category)<a href="{{ route('articles-par-categorie2', ['id' => $category->id]) }}">{{ $category->libelle }}</a>@endforeach</div>
        </details>
    </section>
    <section id="catalogue" class="hp-products hp-section" aria-labelledby="products-title">
        <div class="hp-section-heading"><h2 id="products-title">{{ __('homepage.top_picks') }}<span class="hp-heading-mark" aria-hidden="true">@include('homepage.icon', ['name' => 'spark'])</span></h2><a href="{{ route('boutique') }}">{{ __('homepage.explore_all') }} @include('homepage.icon', ['name' => 'arrow'])</a></div>
        @foreach($homeProductRows->take(2) as $productRow)
            @include('homepage.product-row')
        @endforeach
    </section>
    <section class="hp-promotions" aria-label="{{ __('homepage.explore_categories') }}">
        @foreach([['key' => 'electronics', 'id' => 10008], ['key' => 'home-living', 'id' => 10011], ['key' => 'fashion', 'id' => 10022]] as $promotion)
            <article class="hp-promotion hp-promotion-{{ $promotion['key'] }}"><picture><source srcset="{{ asset('assets/images/homepage/optimized/promo-'.$promotion['key'].'.webp') }}" type="image/webp"><img src="{{ asset('assets/images/homepage/promotions/promo-'.$promotion['key'].'.png') }}" alt="" width="1600" height="960" loading="lazy"></picture><div class="hp-promotion-copy"><p>{{ __('homepage.promo_'.$promotion['key'].'_label') }}</p><h2>{{ __('homepage.promo_'.$promotion['key'].'_title') }}</h2><a href="{{ $categoryUrl($promotion['id']) }}">{{ __('homepage.promo_'.$promotion['key'].'_action') }} @include('homepage.icon', ['name' => 'arrow'])</a></div></article>
        @endforeach
    </section>
    <section class="hp-products hp-products-after hp-section" aria-label="{{ __('homepage.more_categories') }}">
        @foreach($homeProductRows->skip(2) as $productRow)
            @include('homepage.product-row')
        @endforeach
    </section>
    <section id="shops" class="hp-shops hp-section" aria-labelledby="shops-title">
        <div class="hp-section-heading"><h2 id="shops-title">{{ __('homepage.meet_shops') }} <span class="hp-heading-mark" aria-hidden="true">@include('homepage.icon', ['name' => 'heart'])</span></h2><span class="hp-section-note">{{ __('homepage.demo_shop_count', ['count' => $homeShops->count()]) }}</span></div>
        <div class="hp-shop-grid">@foreach($homeShops as $shop)<a class="hp-shop-card" href="{{ route('articles-par-boutique', ['id' => $shop->id]) }}"><div class="hp-shop-surface"><img src="{{ $homeImage($shop->photo) }}" alt="" width="1200" height="600" loading="lazy"><div class="hp-shop-content"><h3>{{ $shop->nom }}</h3><p>{{ __('homepage.browse_shop') }}</p><span>@include('homepage.icon', ['name' => 'arrow'])</span></div></div></a>@endforeach</div>
    </section>
    <section class="hp-products hp-products-discover hp-section" aria-label="{{ __('homepage.more_discoveries') }}">
        @foreach($discoveryRows as $productRow)
            @include('homepage.product-row')
        @endforeach
    </section>
    <section class="hp-discovery" aria-labelledby="discovery-title">
        <span class="hp-discovery-icon" aria-hidden="true">@include('homepage.icon', ['name' => 'search'])</span><div class="hp-discovery-copy"><h2 id="discovery-title">{{ __('homepage.find_favourite') }}</h2><p>{{ __('homepage.discovery_description') }}</p></div><div class="hp-discovery-search"><form action="{{ route('searchPost') }}" method="post" role="search">@csrf<label class="hp-sr-only" for="discovery-search">{{ __('homepage.search') }}</label><input id="discovery-search" type="search" name="rech" placeholder="{{ __('homepage.search_short') }}" required maxlength="150"><button type="submit">{{ __('homepage.search') }}</button></form><p>@include('homepage.icon', ['name' => 'globe']) {{ __('homepage.explore_languages') }}</p></div>
    </section>
    <section class="hp-trust" aria-label="{{ __('homepage.catalogue_at_glance') }}">
        @foreach([
            ['icon' => 'bag', 'heading' => __('homepage.product_count', ['count' => $homeProducts->count()]), 'detail' => __('homepage.illustrative_catalogue')],
            ['icon' => 'grid', 'heading' => __('homepage.category_count', ['count' => $homeCategories->count()]), 'detail' => __('homepage.find_your_category')],
            ['icon' => 'shop', 'heading' => __('homepage.shop_count', ['count' => $homeShops->count()]), 'detail' => __('homepage.discover_shops')],
            ['icon' => 'globe', 'heading' => 'English / Français', 'detail' => __('homepage.choose_language')],
        ] as $fact)<div>@include('homepage.icon', ['name' => $fact['icon']])<p><strong>{{ $fact['heading'] }}</strong><span>{{ $fact['detail'] }}</span></p></div>@endforeach
    </section>
</main>
@endsection
