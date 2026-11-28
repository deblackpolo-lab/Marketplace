@php
    $titleKey=['wishlist'=>'storefront.my_wishlist','addresses'=>'storefront.addresses','password'=>'customerpages.change_password','notifications'=>'storefront.notifications','support'=>'customerpages.get_support'][$page];
    $accountTitle=__($titleKey);
    $pageIcon=['wishlist'=>'heart','addresses'=>'home','password'=>'lock','notifications'=>'bell','support'=>'mail'][$page];
@endphp
@extends('auth.stage16.customer.layout')
@section('account-content')
<section class="sm-panel ca-panel">
    <header class="ca-heading"><span class="ca-heading-icon">@include('auth.stage16.storefront.icon',['name'=>$pageIcon])</span><div><h1>{{ $accountTitle }}</h1><p>{{ __('customerpages.'.$page.'_intro') }}</p></div></header>
    @if($page==='support')
        <div class="ca-support-grid"><section class="ca-information"><span class="ca-support-icon">@include('auth.stage16.storefront.icon',['name'=>'mail'])</span><h2>{{ __('customerpages.contact_team') }}</h2><p>{{ __('customerpages.contact_help') }}</p><a class="sm-button" href="{{ route('contact-us') }}">{{ __('customerpages.open_contact') }}</a></section><section class="ca-information"><span class="ca-support-icon">@include('auth.stage16.storefront.icon',['name'=>'box'])</span><h2>{{ __('customerpages.order_question') }}</h2><p>{{ __('customerpages.order_help') }}</p><a class="sm-button sm-button-outline" href="{{ route('client_commande') }}">{{ __('storefront.my_orders') }}</a></section></div>
        <div class="ca-action-row"><button type="button" class="sm-button sm-button-outline" disabled>{{ __('customerpages.send_request') }}</button><p>{{ __('customerpages.support_gap') }}</p></div>
    @elseif($page==='addresses' && filled($client->adresse))
        <article class="ca-address-card"><span>@include('auth.stage16.storefront.icon',['name'=>'home'])</span><div><h2>{{ __('customerpages.account_address') }}</h2><strong>{{ trim($client->prenom.' '.$client->nom) }}</strong><p>{{ $client->adresse }}</p><small>{{ __('customerpages.address_not_delivery') }}</small></div><button type="button" class="sm-button sm-button-outline" disabled>{{ __('customerpages.edit_address') }}</button></article>
    @else
        @include('auth.stage16.customer.state',['icon'=>$page==='password'?'shield':$pageIcon,'title'=>__('customerpages.'.$page.'_title'),'text'=>__('customerpages.'.$page.'_gap')])
    @endif
    @if($page==='wishlist')
        <div class="ca-state-actions"><a class="sm-button" href="{{ route('boutique') }}">{{ __('storefront.browse_catalogue') }}</a><button type="button" class="sm-button sm-button-outline" disabled>{{ __('customerpages.save_product') }}</button></div>
    @elseif($page==='addresses')
        <div class="ca-action-row"><button type="button" class="sm-button" disabled>{{ __('customerpages.add_address') }}</button><p>{{ __('customerpages.address_management') }}</p></div>
    @elseif($page==='notifications')
        <div class="ca-state-actions"><button type="button" class="sm-button sm-button-outline" disabled>{{ __('customerpages.mark_read') }}</button><button type="button" class="sm-button sm-button-outline" disabled>{{ __('customerpages.notification_settings') }}</button></div>
    @elseif($page==='password')
        <section class="ca-information"><h2>{{ __('customerpages.secure_recovery') }}</h2><p>{{ __('customerpages.recovery_help') }}</p><a class="sm-button sm-button-outline" href="{{ route('password.request') }}">{{ __('customerpages.open_recovery') }}</a></section>
    @endif
</section>
@endsection
