@extends('layouts.app')

@section('title', 'Check-in · '.($event->title ?: 'Event').' · ClubPilot')

@section('content')
    <div class="d-flex justify-content-between align-items-start mb-3">
        <div>
            <p class="text-muted mb-1">{{ $event->club_name }}</p>
            <h1 class="h2 mb-0">Check-in desk</h1>
            <p class="text-muted mb-0">
                <a href="{{ route('events.show', $event) }}">{{ $event->title ?: 'Untitled event' }}</a>
                · {{ $event->starts_at?->format('M j, Y H:i') ?? 'Not scheduled' }}
            </p>
        </div>
        <a class="btn btn-outline-secondary" href="{{ route('registrations.roster', $event) }}">Attendee list</a>
    </div>

    <div class="row mb-4">
        <div class="col-md-4">
            <div class="card card-body text-center">
                <p class="text-muted mb-1">Expected</p>
                <p class="h3 mb-0">{{ $expected->count() }}</p>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card card-body text-center">
                <p class="text-muted mb-1">Checked in</p>
                <p class="h3 mb-0">{{ $checkedInCount }}</p>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card card-body text-center">
                <p class="text-muted mb-1">Attendance rate</p>
                <p class="h3 mb-0">{{ $attendanceRate === null ? '—' : $attendanceRate.'%' }}</p>
            </div>
        </div>
    </div>

    <section class="card card-body mb-4">
        <h2 class="h5">Verify a check-in code</h2>
        <form class="row g-2 align-items-end" method="POST" action="{{ route('attendance.store', $event) }}">
            @csrf
            <div class="col-auto">
                <label class="form-label" for="check_in_code">Attendee code</label>
                <input class="form-control text-uppercase" type="text" name="check_in_code" id="check_in_code"
                       autofocus autocomplete="off" required value="{{ old('check_in_code') }}">
            </div>
            <div class="col-auto">
                <button class="btn btn-primary">Check in</button>
            </div>
        </form>
        @error('check_in_code')<div class="text-danger mt-2">{{ $message }}</div>@enderror
    </section>

    <h2 class="h4">Expected attendees</h2>
    @if ($expected->isEmpty())
        <p>No confirmed registrations for this event yet.</p>
    @else
        <div class="table-responsive">
            <table class="table align-middle">
                <thead><tr><th>Attendee</th><th>Code</th><th>Status</th><th class="text-end">Action</th></tr></thead>
                <tbody>
                    @foreach ($expected as $registration)
                        <tr>
                            <td>{{ $registration->user?->name ?? 'Unknown' }}</td>
                            <td><code>{{ $registration->check_in_code ?? '—' }}</code></td>
                            <td>
                                @if ($registration->attendance)
                                    <span class="badge text-bg-success">Checked in</span>
                                    <span class="text-muted small">
                                        {{ $registration->attendance->checked_in_at?->format('H:i') }}
                                        @if ($registration->attendance->method === \App\Models\Attendance::METHOD_MANUAL)
                                            · manual
                                        @endif
                                    </span>
                                @else
                                    <span class="badge text-bg-secondary">Not arrived</span>
                                @endif
                            </td>
                            <td class="text-end">
                                @if ($registration->attendance)
                                    <form class="d-inline" method="POST" action="{{ route('attendance.destroy', $registration->attendance) }}">
                                        @csrf
                                        @method('DELETE')
                                        <button class="btn btn-sm btn-outline-danger">Undo</button>
                                    </form>
                                @else
                                    <form class="d-inline" method="POST" action="{{ route('attendance.manual', $registration) }}">
                                        @csrf
                                        <button class="btn btn-sm btn-outline-primary">Check in manually</button>
                                    </form>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
@endsection
