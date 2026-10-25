@extends('auth.stage16.layout')
@section('title', __('authstage16.account'))
@section('content')
    <p>{{ __('authstage16.welcome', ['name' => auth('client')->user()->prenom]) }}</p>
    <p>{{ __('authstage16.account_ready') }}</p>
    <form action="{{ route('Deconnexion_client') }}" method="post" class="mt-20">
        @csrf
        <button type="submit" class="register-button mt-0">{{ __('authstage16.sign_out') }}</button>
    </form>
@endsection
