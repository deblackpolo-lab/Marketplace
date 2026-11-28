@php($accountTitle=__('storefront.my_profile'))
@extends('auth.stage16.customer.layout')
@section('account-content')
<section class="sm-panel ca-panel">
    <header class="ca-heading"><span class="ca-heading-icon">@include('auth.stage16.storefront.icon',['name'=>'user'])</span><div><h1>{{ __('storefront.my_profile') }}</h1><p>{{ __('customerpages.profile_intro') }}</p></div></header>
    <dl class="ca-fields">@foreach(['prenom'=>'first_name','nom'=>'last_name','email'=>'email','tel'=>'telephone_optional','adresse'=>'address_optional'] as $field=>$label)<div><dt>{{ __('authstage16.'.$label) }}</dt><dd>{{ filled($client->$field) ? $client->$field : __('customerpages.not_provided') }}</dd></div>@endforeach</dl>
    <div class="ca-action-row"><button class="sm-button" type="button" disabled>{{ __('customerpages.edit_details') }}</button><p>{{ __('customerpages.profile_disabled') }}</p></div>
    <a class="ca-inline-link" href="{{ route('auth.customer.password') }}">@include('auth.stage16.storefront.icon',['name'=>'lock']) {{ __('customerpages.change_password') }}</a>
</section>
@endsection
