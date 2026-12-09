@extends('layouts.app')

@section('title', 'My registrations · ClubPilot')

@section('content')
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h1 class="h2 mb-0">My registrations</h1>
        <a class="btn btn-primary" href="{{ route('registrations.browse') }}">Find events</a>
    </div>

    @if ($myRegistrations->isEmpty())
        <p>You have not registered for any events yet.</p>
    @else
        @foreach ($myRegistrations as $registration)
            <article class="border rounded p-3 mb-3">
                <div class="d-flex justify-content-between align-items-start">
                    <div>
                        <h2 class="h5 mb-1">{{ $registration->event?->title ?: 'Untitled event' }}</h2>
                        <p class="text-muted mb-1">
                            {{ $registration->event?->starts_at?->format('M j, Y H:i') ?? 'Not scheduled' }}
                            – {{ $registration->event?->ends_at?->format('M j, Y H:i') ?? 'Not scheduled' }}
                        </p>
                    </div>
                    @if ($registration->isConfirmed())
                        <span class="badge text-bg-success">Confirmed</span>
                    @elseif ($registration->isWaitlisted())
                        <span class="badge text-bg-warning">Waitlisted</span>
                    @else
                        <span class="badge text-bg-secondary">Cancelled</span>
                    @endif
                </div>

                @if ($registration->isConfirmed() && $registration->check_in_code)
                    <p class="mb-1">Check-in code: <code class="fs-5">{{ $registration->check_in_code }}</code></p>
                @endif

                @if ($registration->isWaitlisted())
                    @php($position = $registrations->waitlistPosition($registration))
                    <p class="mb-1">You are number {{ $position }} on the waitlist. You move up automatically when a seat is released.</p>
                @endif

                @if ($registration->attendance)
                    <p class="mb-1 text-success">
                        Attendance verified on {{ $registration->attendance->checked_in_at?->format('M j, Y H:i') }}.
                    </p>
                @endif

                @if ($registration->event)
                    <a class="btn btn-sm btn-outline-secondary" href="{{ route('agenda.index', $registration->event) }}">View agenda</a>
                @endif

                @if (! $registration->isCancelled())
                    <form class="d-inline" method="POST" action="{{ route('registrations.destroy', $registration) }}">
                        @csrf
                        @method('DELETE')
                        <button class="btn btn-sm btn-outline-danger">Cancel registration</button>
                    </form>
                @endif
            </article>
        @endforeach
        {{ $myRegistrations->links() }}
    @endif
@endsection
