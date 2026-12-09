@extends('layouts.app')

@section('title', 'My registrations · ClubPilot')

@section('content')
    <x-page-header eyebrow="Attend" title="My registrations">
        Your tickets, waitlist places and check-in codes.
        <x-slot:actions>
            <a class="btn btn-primary" href="{{ route('registrations.browse') }}"><x-icon name="search" />Find events</a>
        </x-slot:actions>
    </x-page-header>

    @if ($myRegistrations->isEmpty())
        <x-empty-state icon="ticket" title="No registrations yet">
            You have not registered for any events yet. Browse what’s open and save yourself a seat.
            <x-slot:actions>
                <a class="btn btn-primary" href="{{ route('registrations.browse') }}">Browse open events</a>
            </x-slot:actions>
        </x-empty-state>
    @else
        @foreach ($myRegistrations as $registration)
            <article class="card cp-list-card mb-3">
                <div class="card-body">
                    <div class="d-flex flex-wrap justify-content-between align-items-start gap-2 mb-2">
                        <div class="min-w-0">
                            <h2 class="cp-card-title">{{ $registration->event?->title ?: 'Untitled event' }}</h2>
                            <ul class="cp-meta">
                                <li><x-icon name="calendar" size="14" />{{ $registration->event?->starts_at?->format('M j, Y H:i') ?? 'Not scheduled' }} – {{ $registration->event?->ends_at?->format('M j, Y H:i') ?? 'Not scheduled' }}</li>
                            </ul>
                        </div>
                        <x-status.registration :registration="$registration" />
                    </div>

                    @if ($registration->isConfirmed() && $registration->check_in_code)
                        <div class="d-flex flex-wrap align-items-center gap-2 mt-3 p-3 rounded-3 border bg-body-tertiary">
                            <span class="small fw-semibold text-body-secondary">Check-in code:</span> <code class="cp-code cp-code-lg">{{ $registration->check_in_code }}</code>
                            <span class="small text-body-secondary">Show this at the door.</span>
                        </div>
                    @endif

                    @if ($registration->isWaitlisted())
                        @php($position = $registrations->waitlistPosition($registration))
                        <p class="mb-0 mt-3 d-flex gap-2"><x-icon name="hourglass" class="flex-shrink-0 mt-1 text-warning-emphasis" /><span>You are number {{ $position }} on the waitlist. You move up automatically when a seat is released.</span></p>
                    @endif

                    @if ($registration->attendance)
                        <p class="mb-0 mt-3 d-flex gap-2 text-success-emphasis"><x-icon name="check-circle" class="flex-shrink-0 mt-1" /><span>Attendance verified on {{ $registration->attendance->checked_in_at?->format('M j, Y H:i') }}.</span></p>
                    @endif
                </div>

                @if ($registration->event || ! $registration->isCancelled())
                    <div class="card-footer bg-transparent d-flex flex-wrap gap-2 py-3">
                        @if ($registration->event)
                            <a class="btn btn-sm btn-outline-secondary" href="{{ route('agenda.index', $registration->event) }}"><x-icon name="list" size="13" />View agenda</a>
                        @endif

                        @if (! $registration->isCancelled())
                            <form method="POST" action="{{ route('registrations.destroy', $registration) }}" data-confirm="Cancel your registration for {{ $registration->event?->title ?: 'this event' }}? {{ $registration->isConfirmed() ? 'Your seat will be released to the waitlist.' : 'You will lose your place on the waitlist.' }}">
                                @csrf
                                @method('DELETE')
                                <button class="btn btn-sm btn-outline-danger">Cancel registration</button>
                            </form>
                        @endif
                    </div>
                @endif
            </article>
        @endforeach
        <x-pagination :paginator="$myRegistrations" />
    @endif
@endsection
