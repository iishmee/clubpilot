<?php

namespace App\Policies;

use App\Models\AgendaSession;
use App\Models\Event;
use App\Models\User;

/**
 * F08 — who may read and shape an event agenda.
 *
 * The published programme of an approved event is readable by any signed-in
 * user, because attendees need it to decide whether to register. Building it
 * stays with the organizer who owns the event.
 */
class AgendaPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, AgendaSession $session): bool
    {
        $event = $session->event;

        if ($event === null) {
            return $user->isAdmin();
        }

        return $this->viewEventAgenda($user, $event);
    }

    public function viewEventAgenda(User $user, Event $event): bool
    {
        return $user->isAdmin()
            || $event->organizer_id === $user->id
            || $event->isApproved();
    }

    public function create(User $user, Event $event): bool
    {
        return $user->isOrganizer()
            && $event->organizer_id === $user->id
            && $event->isApproved();
    }

    public function update(User $user, AgendaSession $session): bool
    {
        $event = $session->event;

        return $event !== null && $this->create($user, $event);
    }

    public function delete(User $user, AgendaSession $session): bool
    {
        return $this->update($user, $session);
    }
}
