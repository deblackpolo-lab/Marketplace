@extends('auth.stage16.layout')
@section('title', __('sellerstage18.review_application_title'))
@section('content')
    <p>{{ __('sellerstage18.application_status') }}: {{ __('sellerstage18.status_' . $application->status) }}</p>
    <dl>
        <dt>{{ __('sellerstage18.store_name') }}</dt>
        <dd>{{ $application->profile?->store_name ?? '' }}</dd>
        <dt>{{ __('sellerstage18.description') }}</dt>
        <dd>{{ $application->profile?->description ?? '' }}</dd>
    </dl>
    @if ($application->status === 'pending')
        <form action="{{ route('admin.seller-applications.decision', ['id' => $application->id]) }}" method="post" class="mb-20">
            @csrf
            <input type="hidden" name="decision" value="approved">
            <button type="submit" class="register-button mt-0">{{ __('sellerstage18.approve') }}</button>
        </form>
        <form action="{{ route('admin.seller-applications.decision', ['id' => $application->id]) }}" method="post">
            @csrf
            <input type="hidden" name="decision" value="rejected">
            <div class="mb-20">
                <label for="reason">{{ __('sellerstage18.review_reason') }}</label>
                <textarea id="reason" name="reason" class="form-control" rows="4"
                          maxlength="1000" aria-describedby="reason-help" required>{{ old('reason') }}</textarea>
                <small id="reason-help">{{ __('sellerstage18.rejection_reason_help') }}</small>
            </div>
            <button type="submit" class="register-button mt-0">{{ __('sellerstage18.reject') }}</button>
        </form>
    @elseif ($application->status === 'approved')
        <form action="{{ route('admin.seller-applications.suspend', ['id' => $application->id]) }}" method="post">
            @csrf
            <div class="mb-20">
                <label for="reason">{{ __('sellerstage18.suspension_reason') }}</label>
                <textarea id="reason" name="reason" class="form-control" rows="4"
                          maxlength="1000" required>{{ old('reason') }}</textarea>
            </div>
            <button type="submit" class="register-button mt-0">{{ __('sellerstage18.suspend') }}</button>
        </form>
    @endif
    <div class="stage16-auth-links">
        <a href="{{ route('admin.seller-applications.index') }}">{{ __('sellerstage18.back_review') }}</a>
    </div>
@endsection
