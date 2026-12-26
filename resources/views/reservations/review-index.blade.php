@extends('layouts.app')

@section('title', 'Venue request review · ClubPilot')

@section('content')
    <x-page-header eyebrow="Review" title="Venue requests awaiting review">
        Approving a request assigns the venue for that time. Rejections need a reason, which the organizer will see.
    </x-page-header>
    @forelse ($reservations as $reservation)
        <article class="card cp-list-card mb-3">
            <div class="card-body">
                <div class="d-flex flex-wrap justify-content-between align-items-start gap-2 mb-3">
                    <h2 class="cp-card-title"><a class="text-reset" href="{{ route('reservations.show', $reservation) }}">{{ $reservation->event->title ?: 'Untitled event' }}</a></h2>
                    <x-status.reservation :status="\App\Models\Reservation::STATUS_PENDING" />
                </div>
                <dl class="cp-detail-list">
                    <div><dt>Organizer</dt><dd>{{ $reservation->requester->name }}</dd></div>
                    <div><dt>Requested venue</dt><dd>{{ $reservation->venue->name }} · {{ $reservation->venue->location }}</dd></div>
                    <div><dt>Requested time</dt><dd>{{ $reservation->starts_at->format('M j, Y H:i') }} – {{ $reservation->ends_at->format('M j, Y H:i') }}</dd></div>
                </dl>
            </div>
            <div class="card-footer bg-transparent d-flex flex-wrap align-items-start gap-2 py-3">
                <form method="POST" action="{{ route('reservations.review', $reservation) }}">
                    @csrf
                    <input type="hidden" name="decision" value="approved">
                    <button class="btn btn-success"><x-icon name="check" />Approve and assign venue</button>
                </form>
                <form method="POST" action="{{ route('reservations.review', $reservation) }}" class="cp-reject-form">
                    @csrf
                    <input type="hidden" name="decision" value="rejected">
                    <label class="visually-hidden" for="feedback-{{ $reservation->id }}">Rejection reason for {{ $reservation->event->title }}</label>
                    <div class="input-group">
                        <input class="form-control" id="feedback-{{ $reservation->id }}" name="feedback" placeholder="Reason required to reject" required>
                        <button class="btn btn-outline-danger"><x-icon name="x" />Reject</button>
                    </div>
                </form>
            </div>
        </article>
    @empty
        <x-empty-state icon="check-circle" title="You’re all caught up">
            No venue requests are awaiting review.
        </x-empty-state>
    @endforelse
    <x-pagination :paginator="$reservations" />
@endsection
