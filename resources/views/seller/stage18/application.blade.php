@extends('auth.stage16.layout')
@section('title', __('sellerstage18.application_title'))
@section('content')
    @if ($application)
        <p>{{ __('sellerstage18.application_status') }}: {{ __('sellerstage18.status_' . $application['status']) }}</p>
        <dl>
            <dt>{{ __('sellerstage18.store_name') }}</dt>
            <dd>{{ $profile['store_name'] ?? '' }}</dd>
            <dt>{{ __('sellerstage18.description') }}</dt>
            <dd>{{ $profile['description'] ?? '' }}</dd>
        </dl>
        <p>{{ __('sellerstage18.status_help') }}</p>
    @else
        <p>{{ __('sellerstage18.application_help') }}</p>
        <form action="{{ route('seller.application.store') }}" method="post">
            @csrf
            <div class="mb-20">
                <label for="store_name">{{ __('sellerstage18.store_name') }}</label>
                <input id="store_name" name="store_name" type="text" value="{{ old('store_name') }}"
                       autocomplete="organization" maxlength="150" required>
            </div>
            <div class="mb-20">
                <label for="description">{{ __('sellerstage18.description_optional') }}</label>
                <textarea id="description" name="description" class="form-control" rows="5"
                          maxlength="2000">{{ old('description') }}</textarea>
            </div>
            <button type="submit" class="register-button mt-0">{{ __('sellerstage18.submit_application') }}</button>
        </form>
    @endif
@endsection
