@extends('layouts.app')

@section('title', 'Notifications · ClubPilot')

@section('content')
    <x-page-header eyebrow="Communication" title="Notifications">
        Announcements sent to you. Opening one marks it as read.
    </x-page-header>

    @if ($notifications->isEmpty())
        <x-empty-state icon="inbox" title="No notifications yet">
            You'll be notified here when an announcement is posted for you.
        </x-empty-state>
    @else
        @foreach ($notifications as $notification)
            <a class="card card-body cp-list-card mb-2 text-decoration-none" href="{{ route('announcements.show', $notification->announcement_id) }}">
                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
                    <span @class(['fw-semibold' => $notification->read_at === null])>{{ $notification->message }}</span>
                    <span class="cp-meta">
                        @if ($notification->read_at === null)<x-status tone="accent" icon="circle">New</x-status>@endif
                        {{ $notification->created_at->diffForHumans() }}
                    </span>
                </div>
            </a>
        @endforeach
        <x-pagination :paginator="$notifications" />
    @endif
@endsection