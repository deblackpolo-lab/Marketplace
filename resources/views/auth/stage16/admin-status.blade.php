@extends('auth.stage16.layout')
@section('title', __('authstage16.admin_account'))
@section('content')
    <p>{{ __('authstage16.welcome', ['name' => auth('admin')->user()->nom_user]) }}</p>
    <p>{{ __('authstage16.admin_access_pending') }}</p>
    <form action="{{ route('Deconnexion') }}" method="post" class="mt-20">
        @csrf
        <button type="submit" class="register-button mt-0">{{ __('authstage16.sign_out') }}</button>
    </form>
@endsection
