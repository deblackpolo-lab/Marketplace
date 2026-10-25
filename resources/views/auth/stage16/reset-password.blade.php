@extends('auth.stage16.layout')
@section('title', __('authstage16.reset_password'))
@section('hide-locale', '1')
@section('content')
    <form action="{{ route('password.store') }}" method="post">
        @csrf
        <input type="hidden" name="token" value="{{ $token }}">
        <div class="mb-20">
            <label for="email">{{ __('authstage16.email') }}</label>
            <input id="email" name="email" type="email" value="{{ old('email', $email ?? '') }}"
                   autocomplete="email" maxlength="255" required>
        </div>
        <div class="mb-20">
            <label for="password">{{ __('authstage16.new_password') }}</label>
            <input id="password" name="password" type="password" autocomplete="new-password"
                   aria-describedby="password-help" minlength="12" maxlength="72" required>
            <small id="password-help">{{ __('authstage16.password_rules') }}</small>
        </div>
        <div class="mb-20">
            <label for="password_confirmation">{{ __('authstage16.confirm_password') }}</label>
            <input id="password_confirmation" name="password_confirmation" type="password"
                   autocomplete="new-password" minlength="12" maxlength="72" required>
        </div>
        <button type="submit" class="register-button mt-0">{{ __('authstage16.reset_password') }}</button>
    </form>
    <div class="stage16-auth-links">
        <a href="{{ route('client') }}">{{ __('authstage16.back_login') }}</a>
    </div>
@endsection
