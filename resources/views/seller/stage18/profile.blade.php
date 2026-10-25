@extends('auth.stage16.layout')
@section('title', __('sellerstage18.profile_title'))
@section('content')
    <p>{{ __('sellerstage18.profile_help') }}</p>
    <form action="{{ route('seller.profile.update') }}" method="post">
        @csrf
        <div class="mb-20">
            <label for="store_name">{{ __('sellerstage18.store_name') }}</label>
            <input id="store_name" name="store_name" type="text"
                   value="{{ old('store_name', $profile['store_name']) }}"
                   autocomplete="organization" maxlength="150" required>
        </div>
        <div class="mb-20">
            <label for="description">{{ __('sellerstage18.description_optional') }}</label>
            <textarea id="description" name="description" class="form-control" rows="5"
                      maxlength="2000">{{ old('description', $profile['description'] ?? '') }}</textarea>
        </div>
        <button type="submit" class="register-button mt-0">{{ __('sellerstage18.save_profile') }}</button>
    </form>
@endsection
