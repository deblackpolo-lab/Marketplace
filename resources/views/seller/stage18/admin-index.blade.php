@extends('auth.stage16.layout')
@section('title', __('sellerstage18.review_title'))
@section('content')
    <p>{{ __('sellerstage18.review_help') }}</p>
    @if ($applications->isEmpty())
        <p>{{ __('sellerstage18.no_pending_applications') }}</p>
    @else
        <ul>
            @foreach ($applications as $application)
                <li>
                    <a href="{{ route('admin.seller-applications.show', ['id' => $application->id]) }}">{{ $application->profile?->store_name ?? __('sellerstage18.store_name') }}</a>
                    <span>{{ __('sellerstage18.status_' . $application->status) }}</span>
                </li>
            @endforeach
        </ul>
    @endif
    @if ($applications->hasPages())
        <nav aria-label="{{ __('sellerstage18.review_pagination') }}" class="stage16-auth-links">
            @if ($applications->previousPageUrl())
                <a rel="prev" href="{{ $applications->previousPageUrl() }}">{{ __('sellerstage18.previous_page') }}</a>
            @endif
            @if ($applications->nextPageUrl())
                <a rel="next" href="{{ $applications->nextPageUrl() }}">{{ __('sellerstage18.next_page') }}</a>
            @endif
        </nav>
    @endif
@endsection
