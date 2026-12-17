<?php

namespace App\Policies;

use App\Models\Event;
use App\Models\ExpenseClaim;
use App\Models\User;

class ExpenseClaimPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isAdmin() || $user->isOrganizer();
    }

    public function view(User $user, ExpenseClaim $claim): bool
    {
        return $user->isAdmin() || ($user->isOrganizer() && $claim->user_id === $user->id);
    }

    /** Organizers can claim only against their own approved events. */
    public function create(User $user, ?Event $event = null): bool
    {
        if (! $user->isOrganizer()) {
            return false;
        }

        return $event === null
            || ($event->organizer_id === $user->id && $event->proposal_status === Event::STATUS_APPROVED);
    }

    public function review(User $user, ExpenseClaim $claim): bool
    {
        return $user->isAdmin();
    }

    public function reimburse(User $user, ExpenseClaim $claim): bool
    {
        return $user->isAdmin();
    }
}