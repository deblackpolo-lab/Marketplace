@switch(request()->route('storefront_page'))
    @case('shops') @include('storefront.shops') @break
    @case('cart') @include('storefront.cart') @break
    @case('checkout') @include('storefront.checkout') @break
    @case('confirmation') @include('storefront.confirmation') @break
    @default @include('homepage.index')
@endswitch
