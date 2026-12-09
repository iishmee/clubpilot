@extends('layouts.app')

@section('title', 'Agenda · '.($event->title ?: 'Event').' · ClubPilot')

@section('content')
    <a class="cp-back-link" href="{{ route('events.show', $event) }}"><x-icon name="arrow-left" size="14" />{{ $event->title ?: 'Untitled event' }}</a>
    <x-page-header :eyebrow="$event->club_name" title="Agenda">
        <a href="{{ route('events.show', $event) }}">{{ $event->title ?: 'Untitled event' }}</a>
        · {{ $event->starts_at?->format('M j, Y H:i') ?? 'Not scheduled' }} – {{ $event->ends_at?->format('M j, Y H:i') ?? 'Not scheduled' }}
        @can('create', [\App\Models\AgendaSession::class, $event])
            <x-slot:actions>
                <a class="btn btn-primary" href="{{ route('agenda.create', $event) }}"><x-icon name="plus" />Add session</a>
            </x-slot:actions>
        @endcan
    </x-page-header>

    @if ($event->agendaSessions->isEmpty())
        <x-empty-state icon="calendar" title="No sessions scheduled yet">
            @can('create', [\App\Models\AgendaSession::class, $event])
                Build the running order for the day: talks, workshops and breaks, each with its own time and room.
            @else
                The organizer has not published the running order yet. Check back closer to the event.
            @endcan
            @can('create', [\App\Models\AgendaSession::class, $event])
                <x-slot:actions>
                    <a class="btn btn-primary" href="{{ route('agenda.create', $event) }}"><x-icon name="plus" />Add the first session</a>
                </x-slot:actions>
            @endcan
        </x-empty-state>
    @else
        <div class="card cp-table-card">
            <div class="table-responsive">
                <table class="table table-hover align-middle cp-table cp-table-stack">
                    <thead>
                        <tr>
                            <th>Time</th>
                            <th>Session</th>
                            <th>Speaker</th>
                            <th>Room</th>
                            @can('create', [\App\Models\AgendaSession::class, $event])<th class="text-end">Actions</th>@endcan
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($event->agendaSessions as $session)
                            <tr>
                                <td data-label="Time" class="text-nowrap fw-semibold">
                                    {{ $session->starts_at?->format('M j, H:i') ?? '—' }}
                                    – {{ $session->ends_at?->format('H:i') ?? '—' }}
                                </td>
                                <td class="cp-cell-primary">
                                    <span class="cp-row-title">{{ $session->title }}</span>
                                    @if ($session->description)
                                        <span class="cp-sub">{{ $session->description }}</span>
                                    @endif
                                </td>
                                <td data-label="Speaker">{{ $session->speaker?->name ?? '—' }}</td>
                                <td data-label="Room">{{ $session->room ?? 'Main room' }}</td>
                                @can('create', [\App\Models\AgendaSession::class, $event])
                                    <td class="cp-cell-actions">
                                        <div class="cp-actions">
                                            <a class="btn btn-sm btn-outline-secondary" href="{{ route('agenda.edit', $session) }}"><x-icon name="pencil" size="13" />Edit</a>
                                            <form method="POST" action="{{ route('agenda.destroy', $session) }}" data-confirm="Remove “{{ $session->title }}” from the agenda?">
                                                @csrf
                                                @method('DELETE')
                                                <button class="btn btn-sm btn-outline-danger"><x-icon name="trash" size="13" />Remove</button>
                                            </form>
                                        </div>
                                    </td>
                                @endcan
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    @endif
@endsection
