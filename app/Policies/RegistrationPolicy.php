<?php

namespace App\Policies;

use App\Models\Event;
use App\Models\Registration;
use App\Models\User;

/**
 * F09 — who may register, and who may see the roster.
 *
 * Any signed-in user can take a seat at an approved event that has not ended.
 * The roster belongs to the organizer running the event, plus administrators.
 */
class RegistrationPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, Registration $registration): bool
    {
        return $registration->user_id === $user->id
            || $user->isAdmin()
            || $registration->event?->organizer_id === $user->id;
    }

    public function create(User $user, Event $event): bool
    {
        return $event->isApproved() && ! $this->hasFinished($event);
    }

    /**
     * An attendee may release their own seat; the organizer and administrators
     * may remove someone from the list on their behalf.
     */
    public function cancel(User $user, Registration $registration): bool
    {
        return $this->view($user, $registration);
    }

    /**
     * Seeing the full attendee list and the waitlist behind it.
     */
    public function manage(User $user, Event $event): bool
    {
        return $user->isAdmin() || ($user->isOrganizer() && $event->organizer_id === $user->id);
    }

    private function hasFinished(Event $event): bool
    {
        return $event->ends_at !== null && $event->ends_at->isPast();
    }
}
