@if($panel['compact']??false)
<div class="ad-compact-filters"><fieldset disabled class="ad-form">@foreach($panel['fields']??[] as $field)<label><span>{{ __('adminpages.'.$field) }}</span><select><option>{{ $adDemo?($field==='period'?__('dashboardpages.last_days'):__('adminpages.all')):__('adminpages.not_configured') }}</option></select></label>@endforeach</fieldset><div class="ad-filter-actions"><button type="button" class="ds-button ds-button-primary" disabled>{{ __('adminpages.apply') }}</button><button type="button" class="ds-button" disabled>{{ __('adminpages.reset') }}</button></div></div>
@else
<p class="ad-sensitive-note">{{ __('adminpages.'.($panel['note']??'native_notice')) }}</p>
@if(($panel['mode']??'')==='general')<p class="ad-form-section">{{ __('adminpages.platform_information') }}</p>@endif
<fieldset disabled class="ad-form {{ ($panel['mode']??'')==='general'?'ad-form-grid':'' }}">@foreach($panel['fields']??[] as $field)<label><span>{{ __('adminpages.'.$field) }}</span>@if($field==='description')<textarea rows="4" placeholder="{{ __('adminpages.not_configured') }}">{{ $adDemo?__('adminpages.sample'):'' }}</textarea>@else<input type="text" value="{{ $adDemo?($adData['form'][$field]??''):'' }}" placeholder="{{ __('adminpages.not_configured') }}">@endif</label>@endforeach</fieldset>
@if(($panel['mode']??'')==='general')<p class="ad-form-section">{{ __('adminpages.feature_toggles') }}</p>@foreach(['seller_registration','reviews_toggle','coupons_toggle','banners_toggle','content_toggle'] as $feature)<label class="ad-preference"><span><strong>{{ __('adminpages.'.$feature) }}</strong><small>{{ __('adminpages.illustrative_preference') }}</small></span><input type="checkbox" role="switch" disabled aria-label="{{ __('adminpages.'.$feature) }}"></label>@endforeach
@elseif(($panel['mode']??'')==='security')
@foreach(['two_factor','password_policy','session_timeout','login_alerts','critical_protection'] as $feature)<div class="ad-preference"><span><strong>{{ __('adminpages.'.$feature) }}</strong><small>{{ __('adminpages.not_checked') }}</small></span><button type="button" class="ds-button" disabled>{{ __('adminpages.configure') }}</button></div>@endforeach
@elseif(($panel['mode']??'')==='integrations')
@foreach(['payment_provider','email_service','file_storage','analytics_service'] as $integration)<div class="ad-preference"><span><strong>{{ __('adminpages.'.$integration) }}</strong><small>{{ __('adminpages.no_live_connection') }}</small></span><span class="ad-badge ad-inactive">{{ __('adminpages.not_connected') }}</span></div>@endforeach
@elseif(($panel['mode']??'')==='backup')
<div class="ad-sensitive-note"><strong>{{ __('adminpages.m_last_backup') }}</strong><p>{{ __('adminpages.not_checked') }}</p></div><div class="ad-operation-grid">@foreach(['run_backup','download','restore','configure'] as $action)<button type="button" class="ds-button" disabled title="{{ __('adminpages.disabled') }}">@include('auth.stage16.storefront.icon',['name'=>'drive']) {{ __('adminpages.'.$action) }}</button>@endforeach</div>
@endif
<div class="ad-operation-grid"><button type="button" class="ds-button ds-button-primary" disabled>{{ __('adminpages.save') }}</button><button type="button" class="ds-button" disabled>{{ __('adminpages.configure') }}</button></div>

@endif
