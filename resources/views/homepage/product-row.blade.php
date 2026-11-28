@php($rowHeadingTag = ($productRow['headingLevel'] ?? 3) === 2 ? 'h2' : 'h3')
<section class="hp-product-row{{ $productRow['products']->count() < 5 ? ' hp-product-row--short' : '' }}" aria-labelledby="category-products-{{ $productRow['key'] }}" data-row-key="{{ $productRow['key'] }}"@if($productRow['category']) data-category-id="{{ $productRow['category']->id }}"@endif>
    <div class="hp-product-row-heading">
        <div class="hp-row-title">
            <{{ $rowHeadingTag }} id="category-products-{{ $productRow['key'] }}">{{ $productRow['title'] }}</{{ $rowHeadingTag }}>
        </div>
        <a class="hp-row-link" href="{{ $productRow['url'] }}">{{ $productRow['linkLabel'] }} @include('homepage.icon', ['name' => 'arrow'])</a>
    </div>
    <div class="hp-carousel" data-carousel>
        <div class="hp-product-rail" id="product-rail-{{ $productRow['key'] }}" data-rail aria-label="{{ $productRow['title'] }}">
            @foreach($productRow['products'] as $product)
                @include('homepage.product-card', ['product' => $product, 'productIndex' => $loop->index])
            @endforeach
        </div>
        <button class="hp-rail-arrow hp-rail-prev" type="button" data-direction="-1" aria-label="{{ __('homepage.previous_products') }}" aria-controls="product-rail-{{ $productRow['key'] }}" disabled>@include('homepage.icon', ['name' => 'chevron-left'])</button>
        <button class="hp-rail-arrow hp-rail-next" type="button" data-direction="1" aria-label="{{ __('homepage.next_products') }}" aria-controls="product-rail-{{ $productRow['key'] }}">@include('homepage.icon', ['name' => 'chevron-right'])</button>
    </div>
</section>
