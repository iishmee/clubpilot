@extends('layouts.app')

@section('title', 'Open events · ClubPilot')

@section('content')
    <h1 class="h2 mb-3">Open events</h1>
    <p class="text-muted">Approved events you can register for. Full events put you on the waitlist automatically.</p>

    @if ($events->isEmpty())
        <p>No events are open for registration right now.</p>
    @else
        <div class="row">
            @foreach ($events as $event)
                @php($registration = $mine->get($event->id))
                @php($seatLimit = $event->seatLimit())
                @php($confirmedCount = $registrations->confirmedCount($event))
                <div class="col-md-6 mb-3">
                    <article class="card h-100">
                        <div class="card-body">
                            <p class="text-muted mb-1">{{ $event->club_name }}</p>
                            <h2 class="h5">{{ $event->title }}</h2>
                            <p class="mb-1 text-muted small">
                                {{ $event->starts_at?->format('M j, Y H:i') ?? 'Not scheduled' }}
                                – {{ $event->ends_at?->format('M j, Y H:i') ?? 'Not scheduled' }}
                            </p>
                            <p class="mb-2 text-muted small">
                                Organized by {{ $event->organizer?->name ?? 'Unassigned' }}
                            </p>

                            <p class="mb-2">
                                @if ($seatLimit === null)
                                    <span class="badge text-bg-secondary">Unlimited seats</span>
                                @elseif ($confirmedCount >= $seatLimit)
                                    <span class="badge text-bg-warning">Full · waitlist open</span>
                                @else
                                    <span class="badge text-bg-success">{{ $seatLimit - $confirmedCount }} of {{ $seatLimit }} seats left</span>
                                @endif
                            </p>

                            <a class="btn btn-sm btn-outline-secondary" href="{{ route('agenda.index', $event) }}">View agenda</a>

                            @if ($registration && ! $registration->isCancelled())
                                @if ($registration->isConfirmed())
                                    <span class="badge text-bg-success ms-2">You are registered</span>
                                @else
                                    <span class="badge text-bg-warning ms-2">You are on the waitlist</span>
                                @endif
                                <a class="btn btn-sm btn-link" href="{{ route('registrations.index') }}">Manage</a>
                            @else
                                <form class="d-inline" method="POST" action="{{ route('registrations.store', $event) }}">
                                    @csrf
                                    <button class="btn btn-sm btn-primary">
                                        {{ $seatLimit !== null && $confirmedCount >= $seatLimit ? 'Join waitlist' : 'Register' }}
                                    </button>
                                </form>
                            @endif
                        </div>
                    </article>
                </div>
            @endforeach
        </div>
        {{ $events->links() }}
    @endif
@endsection
