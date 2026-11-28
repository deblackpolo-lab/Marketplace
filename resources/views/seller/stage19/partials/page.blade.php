@php
    $referenceViews=['sales','promotions','reviews','store','reports','payouts','settings'];
    $refDemo=PHP_SAPI==='cli' && defined('SAMASS_SELLER_REFERENCE_RENDERER') && SAMASS_SELLER_REFERENCE_RENDERER===true && isset($sellerPreview) && ($sellerPreview['demo']??false)===true;
    $refData=$refDemo?$sellerPreview:[];
    $refLocale=app()->getLocale();
    $refNumber=fn($value)=>$value===null?'—':number_format((float)$value,0,$refLocale==='fr'?',':'.',$refLocale==='fr'?' ':',');
    $refMoney=fn($value)=>$value===null?'—':$refNumber($value).' FCFA';
@endphp
<div class="sr-reference" data-sr-page="{{ $sellerPage }}" data-sr-demo="{{ $refDemo?'true':'false' }}" data-sr-showing="{{ __('sellerreference.showing') }}" data-sr-of="{{ __('sellerreference.of') }}" data-sr-examples="{{ __('sellerreference.examples') }}" data-sr-prev="{{ __('sellerreference.previous') }}" data-sr-next="{{ __('sellerreference.next') }}">
<p class="sr-mode-note" role="note">@include('auth.stage16.storefront.icon',['name'=>$refDemo?'eye':'lock']) {{ __('sellerreference.'.($refDemo?'demo_notice':'native_notice')) }}</p>
@if(in_array($sellerPage,$referenceViews,true))
@include('seller.stage19.reference.'.$sellerPage)
@endif
</div>
