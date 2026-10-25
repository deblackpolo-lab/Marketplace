@extends('auth.stage16.layout')
@section('title', __('authstage16.forgot_password'))
@section('content')
    <p>{{ __('authstage16.recovery_instructions') }}</p>
    <form action="{{ route('password.email') }}" method="post">
        @csrf
        <div class="mb-20">
            <label for="email">{{ __('authstage16.email') }}</label>
            <input id="email" name="email" type="email" value="{{ old('email') }}"
                   autocomplete="email" maxlength="255" required>
        </div>
        <button type="submit" class="register-button mt-0">{{ __('authstage16.send_reset_link') }}</button>
    </form>
    <div class="stage16-auth-links">
        <a href="{{ route('client') }}">{{ __('authstage16.back_login') }}</a>
    </div>
@endsection
