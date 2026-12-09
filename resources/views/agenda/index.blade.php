@extends('layouts.app')

@section('title', 'Agenda · '.($event->title ?: 'Event').' · ClubPilot')

@section('content')
    <div class="d-flex justify-content-between align-items-start mb-3">
        <div>
            <p class="text-muted mb-1">{{ $event->club_name }}</p>
            <h1 class="h2 mb-0">Agenda</h1>
            <p class="text-muted mb-0">
                <a href="{{ route('events.show', $event) }}">{{ $event->title ?: 'Untitled event' }}</a>
                · {{ $event->starts_at?->format('M j, Y H:i') ?? 'Not scheduled' }} – {{ $event->ends_at?->format('M j, Y H:i') ?? 'Not scheduled' }}
            </p>
        </div>
        @can('create', [\App\Models\AgendaSession::class, $event])
            <a class="btn btn-primary" href="{{ route('agenda.create', $event) }}">Add session</a>
        @endcan
    </div>

    @if ($event->agendaSessions->isEmpty())
        <p>No sessions scheduled yet.</p>
    @else
        <div class="table-responsive">
            <table class="table align-middle">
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
                            <td class="text-nowrap">
                                {{ $session->starts_at?->format('M j, H:i') ?? '—' }}
                                – {{ $session->ends_at?->format('H:i') ?? '—' }}
                            </td>
                            <td>
                                <strong>{{ $session->title }}</strong>
                                @if ($session->description)
                                    <div class="text-muted small">{{ $session->description }}</div>
                                @endif
                            </td>
                            <td>{{ $session->speaker?->name ?? '—' }}</td>
                            <td>{{ $session->room ?? 'Main room' }}</td>
                            @can('create', [\App\Models\AgendaSession::class, $event])
                                <td class="text-end text-nowrap">
                                    <a class="btn btn-sm btn-outline-primary" href="{{ route('agenda.edit', $session) }}">Edit</a>
                                    <form class="d-inline" method="POST" action="{{ route('agenda.destroy', $session) }}">
                                        @csrf
                                        @method('DELETE')
                                        <button class="btn btn-sm btn-outline-danger">Remove</button>
                                    </form>
                                </td>
                            @endcan
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
@endsection
