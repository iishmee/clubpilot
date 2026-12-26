<?php

namespace App\Policies;

use App\Models\Attendance;
use App\Models\Event;
use App\Models\User;

/**
 * F10 — who may run the check-in desk.
 *
 * Only the organizer running the event, or an administrator, can verify
 * attendees. Attendees themselves can see their own attendance record.
 */
class AttendancePolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, Attendance $attendance): bool
    {
        return $attendance->user_id === $user->id
            || $user->isAdmin()
            || $attendance->event?->organizer_id === $user->id;
    }

    public function checkIn(User $user, Event $event): bool
    {
        if (! $event->isApproved()) {
            return false;
        }

        return $user->isAdmin() || ($user->isOrganizer() && $event->organizer_id === $user->id);
    }
}
