@extends('auth.stage16.admin.layout')
@section('dashboard-title',__('dashboardpages.admin_dashboard'))
@section('dashboard-intro',__('dashboardpages.admin_intro'))
@section('dashboard-content')
<div class="ds-dashboard-grid"><div class="ds-primary">
@include('auth.stage16.dashboard.metrics',['metrics'=>[['total_sales','—','cart'],['total_orders','—','bag'],['active_shops','—','shop'],['total_customers','—','user']]])
@include('auth.stage16.dashboard.charts',['isAdmin'=>true])
@include('auth.stage16.dashboard.orders',['management'=>false])
<div class="ds-bottom-grid"><section class="ds-card"><h2>{{ __('dashboardpages.top_shops') }}</h2><div class="ds-table-scroll"><table class="ds-table"><thead><tr><th>{{ __('dashboardpages.sellers') }}</th><th>{{ __('dashboardpages.total_sales') }}</th><th>{{ __('dashboardpages.orders') }}</th></tr></thead><tbody><tr><td colspan="3"><div class="ds-empty ds-empty-small"><p>{{ __('storefront.reporting_unavailable') }}</p></div></td></tr></tbody></table></div></section><section class="ds-card"><h2>{{ __('dashboardpages.category_performance') }}</h2><div class="ds-empty ds-empty-small">@include('auth.stage16.storefront.icon',['name'=>'chart'])<p>{{ __('storefront.reporting_unavailable') }}</p></div><div class="ds-neutral-track"></div></section></div>
</div><aside class="ds-secondary"><section class="ds-card"><h2>{{ __('storefront.quick_actions') }}</h2><div class="ds-quick">@foreach(['add_shop'=>'shop','add_product'=>'box','create_promotion'=>'tag','manage_banners'=>'camera'] as $label=>$icon)<button type="button" disabled title="{{ __('storefront.feature_unavailable') }}">@include('auth.stage16.storefront.icon',['name'=>$icon]) {{ __('dashboardpages.'.$label) }}</button>@endforeach</div></section>
<section class="ds-card"><h2>{{ __('dashboardpages.platform_health') }}</h2><p class="ds-note">{{ __('dashboardpages.health_unavailable') }}</p><ul class="ds-health">@foreach(['website','database','payments','file_storage','email_service'] as $label)<li><span>{{ __('dashboardpages.'.$label) }}</span><strong>—</strong></li>@endforeach</ul></section>
<section class="ds-card"><h2>{{ __('dashboardpages.recent_activity') }}</h2><div class="ds-empty ds-empty-small">@include('auth.stage16.storefront.icon',['name'=>'document'])<p>{{ __('dashboardpages.activity_unavailable') }}</p></div></section>
<section class="ds-card"><h2>{{ __('dashboardpages.alerts') }}</h2><p class="ds-note">{{ __('dashboardpages.alerts_unavailable') }}</p></section>
</aside></div>
<p class="ds-note">{{ __('dashboardpages.no_privilege_claim') }}</p>
@endsection
