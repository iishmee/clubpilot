@extends('layouts.app')

@section('title', ($event->title ?: 'Untitled event').' · ClubPilot')

@section('content')
    @if (auth()->user()->isOrganizer() || auth()->user()->isAdmin())
        <a class="cp-back-link" href="{{ route('events.index') }}"><x-icon name="arrow-left" size="14" />Event proposals</a>
    @endif

    <x-page-header :eyebrow="$event->club_name" :title="$event->title ?: 'Untitled legacy event'">
        <x-slot:actions>
            <x-status.event :status="$event->proposal_status" size="lg" />
        </x-slot:actions>
    </x-page-header>

    <div class="row g-4">
        <div class="col-lg-8 order-2 order-lg-1">
            <section class="card card-body mb-4" aria-labelledby="details-heading">
                <h2 class="cp-section-title" id="details-heading">Proposal details</h2>
                <dl class="cp-detail-list">
                    <div><dt>Organizer</dt><dd>{{ $event->organizer?->name ?? 'Unassigned legacy event' }}</dd></div>
                    <div><dt>Proposed time</dt><dd>{{ $event->starts_at?->format('M j, Y H:i') ?? 'Not scheduled' }} – {{ $event->ends_at?->format('M j, Y H:i') ?? 'Not scheduled' }}</dd></div>
                    <div><dt>Description</dt><dd>{!! nl2br(e($event->description ?? 'No description available.')) !!}</dd></div>
                    <div><dt>Objectives</dt><dd>{!! nl2br(e($event->objectives ?? 'No objectives available.')) !!}</dd></div>
                    <div><dt>Requirements</dt><dd>{{ $event->requirements ?: 'None specified' }}</dd></div>
                    @if ($event->review_feedback)
                        <div>
                            <dt>Latest review feedback</dt>
                            <dd><div class="cp-callout"><x-icon name="message" /><div>{!! nl2br(e($event->review_feedback)) !!}</div></div></dd>
                        </div>
                    @endif
                </dl>
            </section>

            <section class="cp-section" aria-labelledby="reservations-heading">
                <h2 class="cp-section-title" id="reservations-heading">Venue reservations</h2>
                @forelse ($event->reservations as $reservation)
                    <article class="card card-body cp-list-card mb-2">
                        <div class="d-flex flex-wrap justify-content-between align-items-start gap-2">
                            <div class="min-w-0">
                                @if ($reservation->status === \App\Models\Reservation::STATUS_APPROVED)
                                    <p class="mb-1"><strong>Confirmed venue:</strong>
                                        <a href="{{ route('reservations.show', $reservation) }}">{{ $reservation->venue?->name ?? 'Venue' }}</a></p>
                                    <ul class="cp-meta">
                                        <li><x-icon name="map-pin" size="14" />{{ $reservation->venue?->location }}</li>
                                        <li><x-icon name="calendar" size="14" />{{ $reservation->starts_at?->format('M j, Y H:i') }} – {{ $reservation->ends_at?->format('M j, Y H:i') }}</li>
                                    </ul>
                                @elseif ($reservation->status === \App\Models\Reservation::STATUS_PENDING)
                                    <p class="mb-1"><strong>Requested venue:</strong> {{ $reservation->venue?->name ?? 'Venue' }}</p>
                                    <ul class="cp-meta">
                                        <li><x-icon name="calendar" size="14" />{{ $reservation->starts_at?->format('M j, Y H:i') }} – {{ $reservation->ends_at?->format('M j, Y H:i') }}</li>
                                    </ul>
                                @else
                                    <p class="mb-1"><strong>Venue request:</strong> {{ $reservation->venue?->name ?? 'Venue' }}</p>
                                @endif
                            </div>
                            <x-status.reservation :status="$reservation->status" />
                        </div>
                        @if ($reservation->review_feedback)
                            <p class="mb-0 mt-2 small text-body-secondary">{{ $reservation->review_feedback }}</p>
                        @endif
                        <div class="mt-2"><a class="small fw-semibold" href="{{ route('reservations.show', $reservation) }}">Request details</a></div>
                    </article>
                @empty
                    <x-empty-state icon="building" title="No venue requests" size="sm">
                        A venue can be requested once the proposal has been approved.
                    </x-empty-state>
                @endforelse
            </section>

            <section class="cp-section" aria-labelledby="history-heading">
                <h2 class="cp-section-title" id="history-heading">Review history</h2>
                @if ($event->reviews->isNotEmpty())
                    <div class="card card-body">
                        <ol class="cp-timeline">
                            @foreach ($event->reviews as $review)
                                <li>
                                    <span class="cp-timeline-dot" aria-hidden="true"></span>
                                    <div class="d-flex flex-wrap align-items-center gap-2">
                                        <x-status.event :status="$review->decision">{{ str($review->decision)->replace('_', ' ')->title() }}</x-status.event>
                                        <span class="small text-body-secondary">{{ $review->reviewed_at->format('M j, Y H:i') }} by {{ $review->reviewer?->name ?? 'Former reviewer' }}</span>
                                    </div>
                                    @if ($review->feedback)<p class="mb-0 mt-2">{{ $review->feedback }}</p>@endif
                                </li>
                            @endforeach
                        </ol>
                    </div>
                @else
                    <x-empty-state icon="clipboard-check" title="No review decisions yet" size="sm">
                        Decisions from administrators will appear here with their feedback.
                    </x-empty-state>
                @endif
            </section>
        </div>

        <aside class="col-lg-4 order-1 order-lg-2">
            @can('update', $event)
                <section class="card card-body mb-4">
                    <h2 class="cp-card-title">Your proposal</h2>
                    <p class="cp-card-hint">Edit the details, then submit when it is ready for an administrator.</p>
                    <div class="d-grid gap-2">
                        @if (in_array($event->proposal_status, [\App\Models\Event::STATUS_DRAFT, \App\Models\Event::STATUS_REVISION_REQUESTED], true))
                            <form method="POST" action="{{ route('events.submit', $event) }}" class="d-grid">
                                @csrf
                                <button class="btn btn-primary"><x-icon name="send" />Submit for review</button>
                            </form>
                        @endif
                        <a class="btn btn-outline-secondary" href="{{ route('events.edit', $event) }}"><x-icon name="pencil" />Edit proposal</a>
                    </div>
                </section>
            @endcan

            @if (auth()->user()->isAdmin() && $event->proposal_status === \App\Models\Event::STATUS_PENDING_REVIEW)
                <section class="card card-body mb-4" aria-labelledby="review-heading">
                    <h2 class="cp-card-title" id="review-heading">Review proposal</h2>
                    <p class="cp-card-hint">Your decision and feedback are shared with the organizer.</p>
                    <form method="POST" action="{{ route('events.review', $event) }}">
                        @csrf
                        <div class="mb-3">
                            <label class="form-label" for="decision">Decision</label>
                            <select class="form-select" name="decision" id="decision" required>
                                <option value="approved" @selected(old('decision') === 'approved')>Approve</option>
                                <option value="revision_requested" @selected(old('decision') === 'revision_requested')>Request revision</option>
                                <option value="rejected" @selected(old('decision') === 'rejected')>Reject</option>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label" for="feedback">Feedback</label>
                            <textarea @class(['form-control', 'is-invalid' => $errors->has('feedback')]) name="feedback" id="feedback" rows="4" aria-describedby="feedback-help" @error('feedback') aria-invalid="true" @enderror>{{ old('feedback') }}</textarea>
                            <div class="form-text" id="feedback-help">Required for revision or rejection.</div>
                            <x-field-error name="feedback" />
                        </div>
                        <div class="d-grid">
                            <button class="btn btn-primary">Record decision</button>
                        </div>
                    </form>
                </section>
            @endif

            @if ($event->proposal_status === \App\Models\Event::STATUS_APPROVED)
                <section class="card card-body mb-4">
                    <h2 class="cp-card-title">Event tools</h2>
                    <p class="cp-card-hint">This proposal is approved. Plan and run the event from here.</p>
                    <div class="d-grid gap-2">
                        @if ($event->proposal_status === \App\Models\Event::STATUS_APPROVED && auth()->user()->isOrganizer() && auth()->id() === $event->organizer_id)
                            <a class="btn btn-primary" href="{{ route('events.reservations.create', $event) }}"><x-icon name="building" />Request Venue</a>
                        @endif
                        <a class="btn btn-outline-secondary" href="{{ route('agenda.index', $event) }}"><x-icon name="list" />Agenda</a>
                        @can('manage', [\App\Models\Registration::class, $event])
                            <a class="btn btn-outline-secondary" href="{{ route('registrations.roster', $event) }}"><x-icon name="users" />Attendees</a>
                        @endcan
                        @can('checkIn', [\App\Models\Attendance::class, $event])
                            <a class="btn btn-outline-secondary" href="{{ route('attendance.desk', $event) }}"><x-icon name="scan" />Check-in desk</a>
                        @endcan
                    </div>
                </section>
            @endif
        </aside>
    </div>
@endsection
