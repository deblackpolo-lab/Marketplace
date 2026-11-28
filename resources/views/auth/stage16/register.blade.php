@extends('auth.stage16.layout')
@section('auth-mode', 'register')
@section('title', __('authstage16.create_account'))
@section('content')
    <p>{{ __('authstage16.customer_registration') }}</p>
    <form action="{{ route('registerPost') }}" method="post">
        @csrf
        <fieldset class="sm-auth-fields" @disabled(config('auth.foundation_enabled') !== true)>
        <div class="mb-20">
            <label for="nom">{{ __('authstage16.last_name') }}</label>
            <input id="nom" name="nom" type="text" value="{{ old('nom') }}"
                   autocomplete="family-name" maxlength="255" required>
        </div>
        <div class="mb-20">
            <label for="prenom">{{ __('authstage16.first_name') }}</label>
            <input id="prenom" name="prenom" type="text" value="{{ old('prenom') }}"
                   autocomplete="given-name" maxlength="255" required>
        </div>
        <div class="mb-20">
            <label for="email">{{ __('authstage16.email') }}</label>
            <input id="email" name="email" type="email" value="{{ old('email') }}"
                   autocomplete="email" maxlength="255" required>
        </div>
        <div class="mb-20">
            <label for="tel">{{ __('authstage16.telephone_optional') }}</label>
            <input id="tel" name="tel" type="tel" value="{{ old('tel') }}"
                   autocomplete="tel" maxlength="100">
        </div>
        <div class="mb-20">
            <label for="adresse">{{ __('authstage16.address_optional') }}</label>
            <input id="adresse" name="adresse" type="text" value="{{ old('adresse') }}"
                   autocomplete="street-address" maxlength="255">
        </div>
        <div class="mb-20">
            <label for="password">{{ __('authstage16.password') }}</label>
            <input id="password" name="password" type="password" autocomplete="new-password"
                   aria-describedby="password-help" minlength="12" maxlength="72" required>
            <small id="password-help">{{ __('authstage16.password_rules') }}</small>
        </div>
        <div class="mb-20">
            <label for="password_confirmation">{{ __('authstage16.confirm_password') }}</label>
            <input id="password_confirmation" name="password_confirmation" type="password"
                   autocomplete="new-password" minlength="12" maxlength="72" required>
        </div>
        <button type="submit" class="register-button mt-0">{{ __('authstage16.create_account') }}</button>
        </fieldset>
    </form>
    <div class="stage16-auth-links">
        <a href="{{ route('client') }}">{{ __('authstage16.already_registered') }}</a>
    </div>
@endsection
