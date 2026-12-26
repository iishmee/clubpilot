@extends('layouts.app')

@section('title', 'Check-in · '.($event->title ?: 'Event').' · ClubPilot')

@section('content')
    <a class="cp-back-link" href="{{ route('events.show', $event) }}"><x-icon name="arrow-left" size="14" />{{ $event->title ?: 'Untitled event' }}</a>
    <x-page-header :eyebrow="$event->club_name" title="Check-in desk">
        <a href="{{ route('events.show', $event) }}">{{ $event->title ?: 'Untitled event' }}</a>
        · {{ $event->starts_at?->format('M j, Y H:i') ?? 'Not scheduled' }}
        <x-slot:actions>
            <a class="btn btn-outline-secondary" href="{{ route('registrations.roster', $event) }}"><x-icon name="users" />Attendee list</a>
        </x-slot:actions>
    </x-page-header>

    <div class="row g-3 mb-4">
        <div class="col-sm-4">
            <div class="card cp-stat">
                <p class="cp-stat-label">Expected</p>
                <p class="cp-stat-value">{{ $expected->count() }}</p>
            </div>
        </div>
        <div class="col-sm-4">
            <div class="card cp-stat">
                <p class="cp-stat-label">Checked in</p>
                <p class="cp-stat-value">{{ $checkedInCount }}</p>
            </div>
        </div>
        <div class="col-sm-4">
            <div class="card cp-stat">
                <p class="cp-stat-label">Attendance rate</p>
                <p class="cp-stat-value">{{ $attendanceRate === null ? '—' : $attendanceRate.'%' }}</p>
                @if ($attendanceRate !== null)
                    <div class="cp-progress" role="presentation"><span style="width: {{ min(100, $attendanceRate) }}%"></span></div>
                @endif
            </div>
        </div>
    </div>

    <section class="card card-body mb-4" aria-labelledby="verify-heading">
        <h2 class="cp-card-title" id="verify-heading">Verify a check-in code</h2>
        <p class="cp-card-hint">Type the code from the attendee’s “My registrations” page.</p>
        <form method="POST" action="{{ route('attendance.store', $event) }}" class="cp-checkin-form">
            @csrf
            <label class="form-label" for="check_in_code">Attendee code</label>
            <div class="input-group input-group-lg">
                <input @class(['form-control', 'text-uppercase', 'cp-code-input', 'is-invalid' => $errors->has('check_in_code')]) type="text" name="check_in_code" id="check_in_code"
                       autofocus autocomplete="off" autocapitalize="characters" spellcheck="false" required value="{{ old('check_in_code') }}" @error('check_in_code') aria-invalid="true" aria-describedby="check_in_code-error" @enderror>
                <button class="btn btn-success"><x-icon name="check" />Check in</button>
            </div>
            <x-field-error name="check_in_code" />
        </form>
    </section>

    <section class="cp-section" aria-labelledby="expected-heading">
        <h2 class="cp-section-title" id="expected-heading">Expected attendees <span class="cp-count">{{ $expected->count() }}</span></h2>
        @if ($expected->isEmpty())
            <x-empty-state icon="users" title="No one to check in yet" size="sm">
                No confirmed registrations for this event yet. Confirmed attendees will be listed here with their codes.
            </x-empty-state>
        @else
            <div class="card cp-table-card">
                <div class="table-responsive">
                    <table class="table table-hover align-middle cp-table cp-table-stack">
                        <thead><tr><th>Attendee</th><th>Code</th><th>Status</th><th class="text-end">Action</th></tr></thead>
                        <tbody>
                            @foreach ($expected as $registration)
                                <tr>
                                    <td class="cp-cell-primary"><span class="cp-row-title">{{ $registration->user?->name ?? 'Unknown' }}</span></td>
                                    <td data-label="Code"><code class="cp-code">{{ $registration->check_in_code ?? '—' }}</code></td>
                                    <td data-label="Status">
                                        <span class="d-inline-flex flex-wrap align-items-center gap-2">
                                            <x-status.attendance :attendance="$registration->attendance" absent="Not arrived" />
                                            @if ($registration->attendance)
                                                <span class="text-body-secondary small">
                                                    {{ $registration->attendance->checked_in_at?->format('H:i') }}
                                                    @if ($registration->attendance->method === \App\Models\Attendance::METHOD_MANUAL)
                                                        · manual
                                                    @endif
                                                </span>
                                            @endif
                                        </span>
                                    </td>
                                    <td class="cp-cell-actions">
                                        <div class="cp-actions">
                                            @if ($registration->attendance)
                                                <form method="POST" action="{{ route('attendance.destroy', $registration->attendance) }}">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button class="btn btn-sm btn-outline-danger"><x-icon name="undo" size="13" />Undo</button>
                                                </form>
                                            @else
                                                <form method="POST" action="{{ route('attendance.manual', $registration) }}">
                                                    @csrf
                                                    <button class="btn btn-sm btn-outline-success"><x-icon name="check" size="13" />Check in manually</button>
                                                </form>
                                            @endif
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
@endsection
