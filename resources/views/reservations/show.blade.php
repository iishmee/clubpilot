@extends('layouts.app')

@section('title', 'Venue request · ClubPilot')

@section('content')
    @if (auth()->user()->isOrganizer() || auth()->user()->isAdmin())
        <a class="cp-back-link" href="{{ route('reservations.index') }}"><x-icon name="arrow-left" size="14" />Reservations</a>
    @endif
    <x-page-header title="Venue request">
        @if ($reservation->event)
            <a href="{{ route('events.show', $reservation->event) }}">{{ $reservation->event->title ?: 'Untitled legacy event' }}</a>
        @else
            Legacy reservation without an event link.
        @endif
        <x-slot:actions>
            @if ($reservation->status === \App\Models\Reservation::STATUS_APPROVED)
                <x-status.reservation :status="$reservation->status" size="lg">Approved · Confirmed booking</x-status.reservation>
            @else
                <x-status.reservation :status="$reservation->status" size="lg" />
            @endif
        </x-slot:actions>
    </x-page-header>

    <div class="row g-4">
        <div class="col-lg-8">
            <section class="card card-body">
                <dl class="cp-detail-list">
                    <div>
                        <dt>
                            @if ($reservation->status === \App\Models\Reservation::STATUS_APPROVED)
                                Confirmed venue
                            @elseif ($reservation->status === \App\Models\Reservation::STATUS_PENDING)
                                Requested venue
                            @else
                                Requested venue
                            @endif
                        </dt>
                        <dd>{{ $reservation->venue?->name ?? 'Venue unavailable' }} · {{ $reservation->venue?->location ?? 'Location unavailable' }} (capacity {{ $reservation->venue?->capacity ?? 'unknown' }})</dd>
                    </div>
                    <div><dt>Requested time</dt><dd>{{ $reservation->starts_at?->format('M j, Y H:i') ?? 'Unscheduled' }} – {{ $reservation->ends_at?->format('M j, Y H:i') ?? 'Unscheduled' }}</dd></div>
                    <div>
                        <dt>Status</dt>
                        <dd>
                            @if ($reservation->status === \App\Models\Reservation::STATUS_PENDING)
                                Pending Administrator Approval
                            @elseif ($reservation->status === \App\Models\Reservation::STATUS_APPROVED)
                                Approved · Confirmed booking
                            @else
                                Rejected
                            @endif
                        </dd>
                    </div>
                    <div><dt>Requested by</dt><dd>{{ $reservation->requester?->name ?? 'Unknown requester' }}</dd></div>
                    @if ($reservation->reviewer)
                        <div><dt>Reviewed by</dt><dd>{{ $reservation->reviewer->name }} · {{ $reservation->reviewed_at?->format('M j, Y H:i') }}</dd></div>
                    @endif
                    @if ($reservation->review_feedback)
                        <div><dt>Review feedback</dt><dd><div class="cp-callout"><x-icon name="message" /><div>{{ $reservation->review_feedback }}</div></div></dd></div>
                    @endif
                </dl>
            </section>
        </div>

        @if (auth()->user()->isAdmin() && $reservation->status === \App\Models\Reservation::STATUS_PENDING)
            <aside class="col-lg-4">
                <section class="card card-body" aria-labelledby="review-heading">
                    <h2 class="cp-card-title" id="review-heading">Review venue request</h2>
                    <p class="cp-card-hint">Approving assigns this venue for the requested time.</p>
                    <form method="POST" action="{{ route('reservations.review', $reservation) }}" class="d-grid">
                        @csrf
                        <input type="hidden" name="decision" value="approved">
                        <button class="btn btn-success"><x-icon name="check" />Approve and assign venue</button>
                    </form>
                    <hr class="my-4">
                    <form method="POST" action="{{ route('reservations.review', $reservation) }}">
                        @csrf
                        <input type="hidden" name="decision" value="rejected">
                        <div class="mb-3">
                            <label class="form-label" for="feedback">Rejection reason</label>
                            <textarea @class(['form-control', 'is-invalid' => $errors->has('feedback')]) name="feedback" id="feedback" rows="3" required aria-describedby="feedback-help" @error('feedback') aria-invalid="true" @enderror>{{ old('feedback') }}</textarea>
                            <div class="form-text" id="feedback-help">Shared with the organizer.</div>
                            <x-field-error name="feedback" />
                        </div>
                        <div class="d-grid">
                            <button class="btn btn-outline-danger"><x-icon name="x" />Reject request</button>
                        </div>
                    </form>
                </section>
            </aside>
        @endif
    </div>
@endsection
