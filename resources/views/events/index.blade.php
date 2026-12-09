@extends('layouts.app')

@section('title', 'Event proposals · ClubPilot')

@section('content')
    <x-page-header eyebrow="Manage" title="Event proposals">
        Draft, submit and track proposals through administrator review.
        @if (auth()->user()->isOrganizer())
            <x-slot:actions>
                <a class="btn btn-primary" href="{{ route('events.create') }}"><x-icon name="plus" />New proposal</a>
            </x-slot:actions>
        @endif
    </x-page-header>

    @if ($events->isEmpty())
        <x-empty-state icon="file-text" title="No proposals yet">
            @if (auth()->user()->isOrganizer())
                Start a proposal for your next event. It stays a private draft until you submit it for review.
            @else
                When organizers submit event proposals, they will be listed here.
            @endif
            @if (auth()->user()->isOrganizer())
                <x-slot:actions>
                    <a class="btn btn-primary" href="{{ route('events.create') }}"><x-icon name="plus" />New proposal</a>
                </x-slot:actions>
            @endif
        </x-empty-state>
    @else
        <div class="card cp-table-card">
            <div class="table-responsive">
                <table class="table table-hover align-middle cp-table cp-table-stack">
                    <thead><tr><th>Event</th><th>Club</th><th>Organizer</th><th>Status</th><th>Proposed time</th></tr></thead>
                    <tbody>
                        @foreach ($events as $event)
                            <tr>
                                <td class="cp-cell-primary"><a class="cp-row-title" href="{{ route('events.show', $event) }}">{{ $event->title ?: 'Untitled legacy event' }}</a></td>
                                <td data-label="Club">{{ $event->club_name ?: '—' }}</td>
                                <td data-label="Organizer">{{ $event->organizer?->name ?: 'Unassigned' }}</td>
                                <td data-label="Status"><x-status.event :status="$event->proposal_status" /></td>
                                <td data-label="Proposed time" class="small">{{ $event->starts_at?->format('M j, Y H:i') ?? 'Not scheduled' }} – {{ $event->ends_at?->format('M j, Y H:i') ?? 'Not scheduled' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
        <x-pagination :paginator="$events" />
    @endif
@endsection
