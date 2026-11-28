@if($sellerPage==='settings')
<button type="button" class="ds-button" disabled>{{ __('sellerreference.discard') }}</button><button type="button" class="ds-button ds-button-primary" disabled>@include('auth.stage16.storefront.icon',['name'=>'check']) {{ __('sellerreference.save_settings') }}</button>
@elseif($sellerPage==='store')
<button type="button" class="ds-button" disabled>@include('auth.stage16.storefront.icon',['name'=>'eye']) {{ __('sellerreference.preview_shop') }}</button><button type="button" class="ds-button ds-button-primary" disabled>{{ __('sellerreference.edit_profile') }}</button>
@else
<button type="button" class="ds-button" disabled>@include('auth.stage16.storefront.icon',['name'=>'calendar']) {{ __('dashboardpages.last_days') }}</button>
<button type="button" class="ds-button ds-button-primary" disabled>@include('auth.stage16.storefront.icon',['name'=>$sellerPage==='payouts'?'credit-card':'document']) {{ __('sellerreference.'.($sellerPage==='payouts'?'add_method':($sellerPage==='reviews'?'export_reviews':($sellerPage==='promotions'?'export':'download_report')))) }}</button>
@endif
