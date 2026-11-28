@php
    $definitions=json_decode(file_get_contents(resource_path('views/auth/stage16/admin/definitions.json')),true,512,JSON_THROW_ON_ERROR);
    $spec=$definitions[$adminPage]??[];
    $adDemo=PHP_SAPI==='cli'&&defined('SAMASS_ADMIN_REFERENCE_RENDERER')&&SAMASS_ADMIN_REFERENCE_RENDERER===true&&isset($adminPreview)&&($adminPreview['demo']??false)===true;
    $adData=$adDemo?$adminPreview:[];
    $adLocale=app()->getLocale();
    $adNumber=fn($value)=>$value===null?'—':number_format((float)$value,0,$adLocale==='fr'?',':'.',$adLocale==='fr'?' ':',');
    $adMoney=fn($value)=>$value===null?'—':$adNumber($value).' FCFA';
@endphp
<div class="ad-reference" data-ad-root data-ad-demo="{{ $adDemo?'true':'false' }}" data-showing="{{ __('adminpages.showing') }}" data-of="{{ __('adminpages.of') }}" data-examples="{{ __('adminpages.examples') }}" data-previous="{{ __('adminpages.previous') }}" data-next="{{ __('adminpages.next') }}">
<p class="ad-mode-note">@include('auth.stage16.storefront.icon',['name'=>$adDemo?'eye':'lock']) {{ __('adminpages.'.($adDemo?'preview_notice':'native_notice')) }}</p>
@if($spec['metricsFull']??false)@include('auth.stage16.admin.reference.metrics')@include('auth.stage16.admin.reference.tabs')@endif
<div class="{{ ($spec['layout']??'')==='split'?'ad-split':'ad-full' }}"><div class="ad-primary">
@unless($spec['metricsFull']??false)@include('auth.stage16.admin.reference.metrics')@include('auth.stage16.admin.reference.tabs')@endunless
@if(!empty($spec['columns']))<div class="ad-configuration-grid">@foreach($spec['columns'] as $column)<div class="ad-column">@foreach($column as $panel)@include('auth.stage16.admin.reference.panel')@endforeach</div>@endforeach</div>@endif
@if(!empty($spec['filters']))@php $panel=$spec['filters']; @endphp @include('auth.stage16.admin.reference.panel')@endif
@if(!empty($spec['top']))<div class="ad-panels ad-top ad-cols-{{ count($spec['top']) }}">@foreach($spec['top'] as $panel)@include('auth.stage16.admin.reference.panel')@endforeach</div>@endif
@foreach($spec['main']??[] as $panel)@include('auth.stage16.admin.reference.panel')@endforeach
@if(!empty($spec['bottom']))<div class="ad-panels ad-bottom ad-cols-{{ count($spec['bottom']) }}">@foreach($spec['bottom'] as $panel)@include('auth.stage16.admin.reference.panel')@endforeach</div>@endif
</div>@if(!empty($spec['aside']))<aside class="ad-aside">@foreach($spec['aside'] as $panel)@include('auth.stage16.admin.reference.panel')@endforeach</aside>@endif</div>
@if(in_array($adminPage,['transactions','payouts','commissions','invoices'],true))<p class="ds-note">{{ __('adminpages.policy_notice') }} {{ __('adminpages.no_document') }}</p>@endif
</div>
