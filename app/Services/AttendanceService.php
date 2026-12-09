<?php

namespace App\Services;

use App\Models\Attendance;
use App\Models\Event;
use App\Models\Registration;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

/**
 * F10 — Event check-in and attendance verification.
 *
 * Attendance is only recorded against a confirmed registration, so a walk-in,
 * a waitlisted attendee or a cancelled seat cannot be marked present. Each
 * confirmed attendee carries a one-off check-in code that the desk verifies,
 * and a person can only be checked in once per event.
 */
class AttendanceService
{
    /**
     * How long before the event starts the desk opens, in hours.
     */
    public const CHECK_IN_OPENS_HOURS_BEFORE = 24;

    /**
     * How long after the event ends late arrivals can still be recorded, in hours.
     */
    public const CHECK_IN_CLOSES_HOURS_AFTER = 24;

    /**
     * Verify an attendee by the code on their registration.
     */
    public function checkInByCode(Event $event, User $operator, string $code): Attendance
    {
        return DB::transaction(function () use ($event, $operator, $code): Attendance {
            Gate::forUser($operator)->authorize('checkIn', [Attendance::class, $event]);
            $this->guardCheckInWindow($event);

            $registration = Registration::query()
                ->where('event_id', $event->id)
                ->where('check_in_code', mb_strtoupper(trim($code)))
                ->lockForUpdate()
                ->first();

            if ($registration === null) {
                throw ValidationException::withMessages([
                    'check_in_code' => 'No registration for this event matches that check-in code.',
                ]);
            }

            return $this->record($registration, $operator, Attendance::METHOD_CODE);
        });
    }

    /**
     * Record attendance from the roster, for an attendee who lost their code.
     */
    public function checkInManually(Registration $registration, User $operator): Attendance
    {
        return DB::transaction(function () use ($registration, $operator): Attendance {
            $locked = Registration::query()->lockForUpdate()->findOrFail($registration->id);
            $event = Event::query()->findOrFail($locked->event_id);

            Gate::forUser($operator)->authorize('checkIn', [Attendance::class, $event]);
            $this->guardCheckInWindow($event);

            return $this->record($locked, $operator, Attendance::METHOD_MANUAL);
        });
    }

    /**
     * Reverse a check-in recorded by mistake.
     */
    public function undoCheckIn(Attendance $attendance, User $operator): void
    {
        DB::transaction(function () use ($attendance, $operator): void {
            $locked = Attendance::query()->lockForUpdate()->findOrFail($attendance->id);
            $event = Event::query()->findOrFail($locked->event_id);

            Gate::forUser($operator)->authorize('checkIn', [Attendance::class, $event]);

            $locked->delete();
        });
    }

    public function checkedInCount(Event $event): int
    {
        return Attendance::query()->where('event_id', $event->id)->count();
    }

    /**
     * Share of confirmed attendees who actually turned up, as a percentage.
     */
    public function attendanceRate(Event $event): ?float
    {
        $confirmed = Registration::query()
            ->where('event_id', $event->id)
            ->where('status', Registration::STATUS_CONFIRMED)
            ->count();

        if ($confirmed === 0) {
            return null;
        }

        return round(($this->checkedInCount($event) / $confirmed) * 100, 1);
    }

    /**
     * The shared verification rules for both check-in routes.
     */
    private function record(Registration $registration, User $operator, string $method): Attendance
    {
        if (! $registration->isConfirmed()) {
            throw ValidationException::withMessages([
                'check_in_code' => $registration->isWaitlisted()
                    ? 'This attendee is still on the waitlist and cannot be checked in.'
                    : 'This registration was cancelled and cannot be checked in.',
            ]);
        }

        $alreadyPresent = Attendance::query()
            ->where('event_id', $registration->event_id)
            ->where('user_id', $registration->user_id)
            ->exists();

        if ($alreadyPresent) {
            throw ValidationException::withMessages([
                'check_in_code' => 'This attendee has already been checked in.',
            ]);
        }

        return Attendance::query()->create([
            'event_id' => $registration->event_id,
            'user_id' => $registration->user_id,
            'registration_id' => $registration->id,
            'checked_in_by' => $operator->id,
            'checked_in_at' => now(),
            'method' => $method,
        ]);
    }

    private function guardCheckInWindow(Event $event): void
    {
        if ($event->starts_at === null || $event->ends_at === null) {
            return;
        }

        $opensAt = $event->starts_at->copy()->subHours(self::CHECK_IN_OPENS_HOURS_BEFORE);
        $closesAt = $event->ends_at->copy()->addHours(self::CHECK_IN_CLOSES_HOURS_AFTER);

        if (now()->lt($opensAt)) {
            throw ValidationException::withMessages([
                'check_in_code' => 'Check-in opens '.$opensAt->format('M j, Y H:i').' for this event.',
            ]);
        }

        if (now()->gt($closesAt)) {
            throw ValidationException::withMessages([
                'check_in_code' => 'Check-in for this event closed on '.$closesAt->format('M j, Y H:i').'.',
            ]);
        }
    }
}
