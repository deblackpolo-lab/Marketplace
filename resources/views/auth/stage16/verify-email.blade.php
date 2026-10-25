@extends('auth.stage16.layout')
@section('title', __('authstage16.verify_email'))
@section('content')
    <p>{{ __('authstage16.verification_instructions') }}</p>
    <form action="{{ route('verification.send') }}" method="post">
        @csrf
        <button type="submit" class="register-button mt-0">{{ __('authstage16.resend_verification') }}</button>
    </form>
    <form action="{{ route('Deconnexion_client') }}" method="post" class="mt-20">
        @csrf
        <button type="submit" class="register-button mt-0">{{ __('authstage16.sign_out') }}</button>
    </form>
@endsection
