@extends('auth.stage16.layout')
@section('title', __('authstage16.admin_login'))
@section('content')
    <form action="{{ route('loginPost') }}" method="post">
        @csrf
        <div class="mb-20">
            <label for="login">{{ __('authstage16.login') }}</label>
            <input id="login" name="login" type="text" autocomplete="username" maxlength="255" required>
        </div>
        <div class="mb-20">
            <label for="password">{{ __('authstage16.password') }}</label>
            <input id="password" name="password" type="password" autocomplete="current-password" maxlength="72" required>
        </div>
        <button type="submit" class="register-button mt-0">{{ __('authstage16.sign_in') }}</button>
    </form>
    <p class="mt-20 mb-0">{{ __('authstage16.admin_recovery_unavailable') }}</p>
    <div class="stage16-auth-links">
        <a href="{{ route('client') }}">{{ __('authstage16.client_login') }}</a>
    </div>
@endsection
