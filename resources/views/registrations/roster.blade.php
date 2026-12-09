@extends('layouts.app')

@section('title', 'Attendees · '.($event->title ?: 'Event').' · ClubPilot')

@section('content')
    <div class="d-flex justify-content-between align-items-start mb-3">
        <div>
            <p class="text-muted mb-1">{{ $event->club_name }}</p>
            <h1 class="h2 mb-0">Attendees</h1>
            <p class="text-muted mb-0">
                <a href="{{ route('events.show', $event) }}">{{ $event->title ?: 'Untitled event' }}</a>
            </p>
        </div>
        <a class="btn btn-primary" href="{{ route('attendance.desk', $event) }}">Open check-in desk</a>
    </div>

    <section class="card card-body mb-4">
        <h2 class="h5">Seat limit</h2>
        <p class="text-muted mb-2">
            @if ($seatLimit === null)
                No limit set, so every registration is confirmed straight away.
            @else
                {{ $confirmed->count() }} of {{ $seatLimit }} seats taken, {{ $waitlisted->count() }} waiting.
            @endif
        </p>
        <form class="row g-2 align-items-end" method="POST" action="{{ route('registrations.capacity', $event) }}">
            @csrf
            <div class="col-auto">
                <label class="form-label" for="registration_capacity">Seats</label>
                <input class="form-control" type="number" min="0" name="registration_capacity" id="registration_capacity"
                       value="{{ old('registration_capacity', $event->registration_capacity) }}" placeholder="Unlimited">
            </div>
            <div class="col-auto">
                <button class="btn btn-outline-primary">Update limit</button>
            </div>
        </form>
        <div class="form-text">Raising the limit promotes waitlisted attendees automatically.</div>
        @error('registration_capacity')<div class="text-danger">{{ $message }}</div>@enderror
    </section>

    <h2 class="h4">Confirmed ({{ $confirmed->count() }})</h2>
    @if ($confirmed->isEmpty())
        <p>Nobody has registered yet.</p>
    @else
        <div class="table-responsive mb-4">
            <table class="table align-middle">
                <thead><tr><th>Attendee</th><th>Registered</th><th>Check-in code</th><th>Attendance</th><th></th></tr></thead>
                <tbody>
                    @foreach ($confirmed as $registration)
                        <tr>
                            <td>{{ $registration->user?->name ?? 'Unknown' }}</td>
                            <td>{{ $registration->registered_at?->format('M j, Y H:i') ?? '—' }}</td>
                            <td><code>{{ $registration->check_in_code ?? '—' }}</code></td>
                            <td>
                                @if ($registration->attendance)
                                    <span class="badge text-bg-success">Checked in</span>
                                @else
                                    <span class="badge text-bg-secondary">Not yet</span>
                                @endif
                            </td>
                            <td class="text-end">
                                <form class="d-inline" method="POST" action="{{ route('registrations.destroy', $registration) }}">
                                    @csrf
                                    @method('DELETE')
                                    <button class="btn btn-sm btn-outline-danger">Remove</button>
                                </form>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif

    <h2 class="h4">Waitlist ({{ $waitlisted->count() }})</h2>
    @if ($waitlisted->isEmpty())
        <p>Nobody is waiting.</p>
    @else
        <div class="table-responsive">
            <table class="table align-middle">
                <thead><tr><th>Position</th><th>Attendee</th><th>Joined the waitlist</th></tr></thead>
                <tbody>
                    @foreach ($waitlisted as $index => $registration)
                        <tr>
                            <td>{{ $index + 1 }}</td>
                            <td>{{ $registration->user?->name ?? 'Unknown' }}</td>
                            <td>{{ $registration->registered_at?->format('M j, Y H:i') ?? '—' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
@endsection
