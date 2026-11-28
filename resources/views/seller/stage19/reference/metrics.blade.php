<div class="sr-metrics sr-metrics-{{ count($tiles) }}">
@foreach($tiles as $tile)
<section class="sr-tile sr-tone-{{ $tile[3]??'blue' }}">
<span class="sr-tile-icon">@include('auth.stage16.storefront.icon',['name'=>$tile[2]])</span><div><h2>{{ __('sellerreference.'.$tile[0]) }}</h2><strong>{{ $refDemo?(is_float($tile[1])?number_format($tile[1],1,$refLocale==='fr'?',':'.',$refLocale==='fr'?' ':','):$refNumber($tile[1])):'—' }}@if($refDemo && !empty($tile[4]))<small>{{ $tile[4] }}</small>@endif</strong><p>{{ $refDemo?__('sellerreference.'.($tile[0]==='available_balance'?'not_withdrawable':'sample')):__('sellerreference.unavailable') }}</p></div>
</section>
@endforeach
</div>
