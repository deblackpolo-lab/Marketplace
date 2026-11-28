@extends('auth.stage16.layout')
@section('auth-mode', 'login')
@section('title', __('authstage16.client_login'))
@section('content')
    <form action="{{ route('clientPost') }}" method="post">
        @csrf
        <fieldset class="sm-auth-fields" @disabled(config('auth.foundation_enabled') !== true)>
        <div class="mb-20">
            <label for="email">{{ __('authstage16.email') }}</label>
            <input id="email" name="email" type="email" value="{{ old('email') }}"
                   autocomplete="username" maxlength="255" required>
        </div>
        <div class="mb-20">
            <label for="password">{{ __('authstage16.password') }}</label>
            <input id="password" name="password" type="password" autocomplete="current-password" maxlength="72" required>
        </div>
<div class="sm-login-options"><label><input type="checkbox" disabled> {{ __('storefront.remember_me') }}</label><a href="{{ route('password.request') }}">{{ __('authstage16.forgot_password') }}</a></div>
        <button type="submit" class="register-button mt-0">{{ __('authstage16.sign_in') }}</button>
        </fieldset>
    </form>
    <div class="stage16-auth-links">
        <a href="{{ route('register') }}">{{ __('authstage16.create_account') }}</a>

    </div>
@endsection
