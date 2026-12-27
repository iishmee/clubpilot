@extends('layouts.app')

@section('title', 'Attendees · '.($event->title ?: 'Event').' · ClubPilot')

@section('content')
    <a class="cp-back-link" href="{{ route('events.show', $event) }}"><x-icon name="arrow-left" size="14" />{{ $event->title ?: 'Untitled event' }}</a>
    <x-page-header :eyebrow="$event->club_name" title="Attendees">
        <a href="{{ route('events.show', $event) }}">{{ $event->title ?: 'Untitled event' }}</a>
        <x-slot:actions>
            <a class="btn btn-primary" href="{{ route('attendance.desk', $event) }}"><x-icon name="scan" />Open check-in desk</a>
        </x-slot:actions>
    </x-page-header>

    <section class="card card-body mb-4" aria-labelledby="seat-limit-heading">
        <div class="row g-4 align-items-center">
            <div class="col-md-6">
                <h2 class="cp-card-title" id="seat-limit-heading">Seat limit</h2>
                <p class="text-body-secondary mb-0">
                    @if ($seatLimit === null)
                        No limit set, so every registration is confirmed straight away.
                    @else
                        {{ $confirmed->count() }} of {{ $seatLimit }} seats taken, {{ $waitlisted->count() }} waiting.
                    @endif
                </p>
                @if ($seatLimit !== null && $seatLimit > 0)
                    <div class="cp-progress" role="presentation"><span style="width: {{ min(100, round($confirmed->count() / $seatLimit * 100)) }}%"></span></div>
                @endif
            </div>
            <div class="col-md-6">
                <form method="POST" action="{{ route('registrations.capacity', $event) }}">
                    @csrf
                    <label class="form-label" for="registration_capacity">Seats</label>
                    <div class="input-group">
                        <input @class(['form-control', 'is-invalid' => $errors->has('registration_capacity')]) type="number" min="0" name="registration_capacity" id="registration_capacity"
                               value="{{ old('registration_capacity', $event->registration_capacity) }}" placeholder="Unlimited" inputmode="numeric" aria-describedby="capacity-help" @error('registration_capacity') aria-invalid="true" @enderror>
                        <button class="btn btn-outline-primary">Update limit</button>
                    </div>
                    <div class="form-text" id="capacity-help">Leave empty for unlimited. Raising the limit promotes waitlisted attendees automatically.</div>
                    <x-field-error name="registration_capacity" />
                </form>
            </div>
        </div>
    </section>

    <section class="cp-section" aria-labelledby="confirmed-heading">
        <h2 class="cp-section-title" id="confirmed-heading">Confirmed <span class="cp-count">{{ $confirmed->count() }}</span></h2>
        @if ($confirmed->isEmpty())
            <x-empty-state icon="users" title="Nobody has registered yet" size="sm">
                Share the event from “Open events”. Confirmed attendees and their check-in codes will appear here.
            </x-empty-state>
        @else
            <div class="card cp-table-card">
                <div class="table-responsive">
                    <table class="table table-hover align-middle cp-table cp-table-stack">
                        <thead><tr><th>Attendee</th><th>Registered</th><th>Check-in code</th><th>Attendance</th><th><span class="visually-hidden">Actions</span></th></tr></thead>
                        <tbody>
                            @foreach ($confirmed as $registration)
                                <tr>
                                    <td class="cp-cell-primary"><span class="cp-row-title">{{ $registration->user?->name ?? 'Unknown' }}</span></td>
                                    <td data-label="Registered" class="small">{{ $registration->registered_at?->format('M j, Y H:i') ?? '—' }}</td>
                                    <td data-label="Check-in code"><code class="cp-code">{{ $registration->check_in_code ?? '—' }}</code></td>
                                    <td data-label="Attendance"><x-status.attendance :attendance="$registration->attendance" /></td>
                                    <td class="cp-cell-actions">
                                        <div class="cp-actions">
                                            <form method="POST" action="{{ route('registrations.destroy', $registration) }}" data-confirm="Remove {{ $registration->user?->name ?? 'this attendee' }} from the event? Their seat will be released to the waitlist.">
                                                @csrf
                                                @method('DELETE')
                                                <button class="btn btn-sm btn-outline-danger">Remove</button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        @endif
    </section>

    <section class="cp-section" aria-labelledby="waitlist-heading">
        <h2 class="cp-section-title" id="waitlist-heading">Waitlist <span class="cp-count">{{ $waitlisted->count() }}</span></h2>
        @if ($waitlisted->isEmpty())
            <x-empty-state icon="hourglass" title="Nobody is waiting" size="sm">
                When the event is full, new registrations queue here in order.
            </x-empty-state>
        @else
            <div class="card cp-table-card">
                <div class="table-responsive">
                    <table class="table table-hover align-middle cp-table cp-table-stack">
                        <thead><tr><th>Position</th><th>Attendee</th><th>Joined the waitlist</th></tr></thead>
                        <tbody>
                            @foreach ($waitlisted as $index => $registration)
                                <tr>
                                    <td data-label="Position" class="fw-semibold">#{{ $index + 1 }}</td>
                                    <td data-label="Attendee">{{ $registration->user?->name ?? 'Unknown' }}</td>
                                    <td data-label="Joined the waitlist" class="small">{{ $registration->registered_at?->format('M j, Y H:i') ?? '—' }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        @endif
    </section>
@if ($event->attendances()->exists())
<section class="card card-body my-3"><h2 class="h5">Participant certificates</h2>
<form method="POST" action="{{ route('certificates.participant', $event) }}">@csrf
<label class="form-label" for="certificate-user">Verified attendee</label>
<select class="form-select" name="user_id" id="certificate-user">@foreach ($event->attendances()->with('user')->get() as $attendance)<option value="{{ $attendance->user_id }}">{{ $attendance->user?->name }}</option>@endforeach</select>
<button class="btn btn-primary mt-2">Issue participant certificate</button></form></section>@endif
@endsection
