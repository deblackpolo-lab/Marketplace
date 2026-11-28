@php
    $productHeadingTag = ($productRow['headingLevel'] ?? 3) === 2 ? 'h3' : 'h4';
    $isCuratedPick = $productRow['category'] && (int) $product->categorie_id !== (int) $productRow['category']->id;
    $actualCategory = $categoryById->get($product->categorie_id);
@endphp
<article class="hp-product-card" data-product-id="{{ $product->id }}" data-product-category="{{ $product->categorie_id }}">
    <div class="hp-product-surface">
    @if($isCuratedPick)<span class="hp-curated-pick" title="{{ __('homepage.curated_from', ['category' => $actualCategory?->libelle ?? '']) }}">{{ __('homepage.curated_pick') }}<span class="hp-sr-only"> — {{ __('homepage.curated_from', ['category' => $actualCategory?->libelle ?? '']) }}</span></span>@endif
    <a class="hp-product-picture" href="{{ route('produit.show', ['id' => $product->id]) }}" tabindex="-1" aria-hidden="true"><img src="{{ $homeImage($product->image_produit) }}" alt="" width="1024" height="1024" loading="{{ $productIndex < 4 ? 'eager' : 'lazy' }}"></a>
    <div class="hp-product-content">
        <{{ $productHeadingTag }} class="hp-product-title"><a href="{{ route('produit.show', ['id' => $product->id]) }}">{{ $product->designation }}</a></{{ $productHeadingTag }}>
        <div class="hp-product-rating"><span class="hp-unrated-stars" aria-hidden="true">@for($star = 0; $star < 5; $star++)@include('homepage.icon', ['name' => 'star'])@endfor</span><span>{{ __('homepage.unrated') }}</span></div>
        <div class="hp-product-bottom">
            <p class="hp-price">{{ number_format((float) $product->prix, 0, app()->getLocale() === 'fr' ? ',' : '.', app()->getLocale() === 'fr' ? "\u{202F}" : ',') }} <span>FCFA</span></p>
            <button class="hp-product-action hp-cart-unavailable" type="button" disabled aria-label="{{ __('homepage.cart_unavailable') }}" title="{{ __('homepage.cart_unavailable') }}">@include('homepage.icon', ['name' => 'cart'])</button>
        </div>
    </div>
    </div>
</article>
