<?php

namespace App\Actions;

use App\Models\Event;
use App\Models\Reservation;
use App\Models\User;
use App\Models\Venue;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class ReviewVenueReservation
{
    /**
     * Record an administrator's decision on a pending venue request.
     *
     * Overlapping requests are allowed to sit side by side while pending; the
     * conflict is only enforced at approval time, so the administrator decides
     * which event actually gets the room.
     */
    public function handle(
        int $reservationId,
        User $reviewer,
        string $decision,
        ?string $feedback = null,
    ): Reservation {
        return DB::transaction(function () use ($reservationId, $reviewer, $decision, $feedback): Reservation {
            $reservation = Reservation::query()->findOrFail($reservationId);

            $event = Event::query()->lockForUpdate()->findOrFail($reservation->event_id);

            // Lock the venue before the reservation so two administrators approving
            // different requests for the same room serialize against each other.
            if ($reservation->venue_id !== null) {
                Venue::query()->lockForUpdate()->find($reservation->venue_id);
            }

            $lockedReservation = Reservation::query()->lockForUpdate()->findOrFail($reservationId);
            Gate::forUser($reviewer)->authorize('review', $lockedReservation);

            if ($decision === Reservation::STATUS_APPROVED && $this->conflictsWithApprovedBooking($lockedReservation)) {
                throw ValidationException::withMessages([
                    'decision' => 'This venue is already assigned for an overlapping time. Reject this request or choose another slot.',
                ]);
            }

            if ($decision === Reservation::STATUS_APPROVED) {
                $venue = Venue::query()->findOrFail($lockedReservation->venue_id);
                if ($venue->availability_status !== 'available' || ! $event->isApproved()) {
                    throw ValidationException::withMessages(['decision' => 'An active venue and approved event are required.']);
                }
                if ($venue->capacity !== null && $event->registrations()->where('status', 'confirmed')->count() > $venue->capacity) {
                    throw ValidationException::withMessages(['decision' => 'The venue is smaller than the confirmed attendee count.']);
                }
            }

            $lockedReservation->update([
                'status' => $decision,
                'review_feedback' => $feedback,
                'reviewer_id' => $reviewer->id,
                'reviewed_at' => now(),
            ]);

            return $lockedReservation;
        });
    }

    /**
     * A booking clashes when it shares a venue with an approved reservation and the
     * two time ranges overlap. Touching ranges (10:00-11:00 and 11:00-12:00) do not
     * overlap, so back-to-back bookings in the same room stay allowed.
     */
    private function conflictsWithApprovedBooking(Reservation $reservation): bool
    {
        if ($reservation->venue_id === null || $reservation->starts_at === null || $reservation->ends_at === null) {
            return false;
        }

        return Reservation::query()
            ->where('venue_id', $reservation->venue_id)
            ->whereKeyNot($reservation->id)
            ->where('status', Reservation::STATUS_APPROVED)
            ->where(function (Builder $query) use ($reservation): void {
                $query->where('starts_at', '<', $reservation->ends_at)
                    ->where('ends_at', '>', $reservation->starts_at);
            })
            ->lockForUpdate()->get(['id'])->isNotEmpty();
    }
}
