<?php

namespace App\Services;

use App\Models\Event;
use App\Models\Registration;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * F09 — Event registration with automatic waitlisting.
 *
 * Seats are handed out first come, first served. Once the seat limit is reached
 * further attendees are placed on a waitlist in registration order, and whenever
 * a confirmed seat is released the next person on that waitlist is promoted
 * automatically — nobody has to approve it by hand.
 */
class RegistrationService
{
    public function register(Event $event, User $user): Registration
    {
        return DB::transaction(function () use ($event, $user): Registration {
            // Lock the event so two attendees cannot both claim the last seat.
            $lockedEvent = Event::query()->lockForUpdate()->findOrFail($event->id);
            Gate::forUser($user)->authorize('create', [Registration::class, $lockedEvent]);

            $existing = Registration::query()
                ->where('event_id', $lockedEvent->id)
                ->where('user_id', $user->id)
                ->lockForUpdate()
                ->first();

            if ($existing !== null && ! $existing->isCancelled()) {
                throw ValidationException::withMessages([
                    'event_id' => $existing->isWaitlisted()
                        ? 'You are already on the waitlist for this event.'
                        : 'You are already registered for this event.',
                ]);
            }

            $confirmed = $this->hasFreeSeat($lockedEvent);

            $attributes = [
                'status' => $confirmed ? Registration::STATUS_CONFIRMED : Registration::STATUS_WAITLISTED,
                'registered_at' => now(),
                'confirmed_at' => $confirmed ? now() : null,
                'cancelled_at' => null,
                'check_in_code' => $confirmed ? $this->generateCheckInCode() : null,
            ];

            if ($existing !== null) {
                // A previously cancelled attendee re-joins at the back of the queue.
                $existing->update($attributes);

                return $existing;
            }

            return Registration::query()->create([
                'event_id' => $lockedEvent->id,
                'user_id' => $user->id,
                ...$attributes,
            ]);
        });
    }

    /**
     * Release a seat. If it was a confirmed seat, the waitlist moves up by one.
     */
    public function cancel(Registration $registration, User $actor): Registration
    {
        return DB::transaction(function () use ($registration, $actor): Registration {
            // Take the event lock before the registration lock, in the same order
            // as register(), so two attendees acting at once cannot deadlock.
            $event = $registration->event_id === null
                ? null
                : Event::query()->lockForUpdate()->find($registration->event_id);

            $locked = Registration::query()->lockForUpdate()->findOrFail($registration->id);
            Gate::forUser($actor)->authorize('cancel', $locked);

            if ($locked->isCancelled()) {
                throw ValidationException::withMessages([
                    'registration' => 'This registration has already been cancelled.',
                ]);
            }

            if ($locked->attendance()->exists()) {
                throw ValidationException::withMessages(['registration' => 'Reverse attendance before cancelling this registration.']);
            }

            $freedSeat = $locked->isConfirmed();

            $locked->update([
                'status' => Registration::STATUS_CANCELLED,
                'cancelled_at' => now(),
                'confirmed_at' => null,
                'check_in_code' => null,
            ]);

            if ($freedSeat && $event !== null) {
                $this->promoteWaitlist($event);
            }

            return $locked;
        });
    }

    /**
     * Move waitlisted attendees into every seat that is currently free, oldest
     * registration first. Safe to call repeatedly — it is a no-op when the event
     * is full or the waitlist is empty.
     *
     * @return Collection<int, Registration>
     */
    public function promoteWaitlist(Event $event): Collection
    {
        return DB::transaction(function () use ($event): Collection {
            $event = Event::query()->lockForUpdate()->findOrFail($event->id);
            $seatLimit = $event->seatLimit();
            $promoted = new Collection;

            if ($seatLimit === null) {
                // No limit configured, so nobody should be sitting on a waitlist.
                $waiting = $this->waitlistQueue($event)->get();
            } else {
                $freeSeats = $seatLimit - $this->confirmedCount($event);

                if ($freeSeats < 1) {
                    return $promoted;
                }

                $waiting = $this->waitlistQueue($event)->limit($freeSeats)->get();
            }

            foreach ($waiting as $registration) {
                $registration->update([
                    'status' => Registration::STATUS_CONFIRMED,
                    'confirmed_at' => now(),
                    'check_in_code' => $registration->check_in_code ?? $this->generateCheckInCode(),
                ]);

                $promoted->push($registration);
            }

            return $promoted;
        });
    }

    public function confirmedCount(Event $event): int
    {
        return Registration::query()
            ->where('event_id', $event->id)
            ->where('status', Registration::STATUS_CONFIRMED)
            ->count();
    }

    public function waitlistCount(Event $event): int
    {
        return Registration::query()
            ->where('event_id', $event->id)
            ->where('status', Registration::STATUS_WAITLISTED)
            ->count();
    }

    /**
     * Where an attendee stands in the queue, counting from 1.
     */
    public function waitlistPosition(Registration $registration): ?int
    {
        if (! $registration->isWaitlisted() || $registration->event_id === null) {
            return null;
        }

        $ahead = Registration::query()
            ->where('event_id', $registration->event_id)
            ->where('status', Registration::STATUS_WAITLISTED)
            ->where(function ($query) use ($registration): void {
                $query->where('registered_at', '<', $registration->registered_at)
                    ->orWhere(function ($tie) use ($registration): void {
                        $tie->where('registered_at', $registration->registered_at)
                            ->where('id', '<', $registration->id);
                    });
            })
            ->count();

        return $ahead + 1;
    }

    private function hasFreeSeat(Event $event): bool
    {
        $seatLimit = $event->seatLimit();

        return $seatLimit === null || $this->confirmedCount($event) < $seatLimit;
    }

    /**
     * @return Builder<Registration>
     */
    private function waitlistQueue(Event $event)
    {
        return Registration::query()
            ->where('event_id', $event->id)
            ->where('status', Registration::STATUS_WAITLISTED)
            ->orderBy('registered_at')
            ->orderBy('id')
            ->lockForUpdate();
    }

    private function generateCheckInCode(): string
    {
        do {
            $code = Str::upper(Str::random(8));
        } while (Registration::query()->where('check_in_code', $code)->exists());

        return $code;
    }
}
