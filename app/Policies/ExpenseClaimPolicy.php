<?php

namespace App\Policies;

use App\Models\Event;
use App\Models\ExpenseClaim;
use App\Models\User;

class ExpenseClaimPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isAdmin() || $user->isOrganizer() || $user->managedClubIds(['representative', 'treasurer', 'expense_reviewer']) !== [];
    }

    public function view(User $user, ExpenseClaim $claim): bool
    {
        return $user->isAdmin() || (int) $claim->user_id === (int) $user->id || $this->review($user, $claim);
    }

    /** Organizers can claim only against their own approved events. */
    public function create(User $user, ?Event $event = null): bool
    {
        if ($event === null) {
            return $user->isOrganizer() || $user->managedClubIds(['representative', 'treasurer']) !== [];
        }

        return $event->isApproved() && (($user->isOrganizer() && (int) $event->organizer_id === (int) $user->id)
            || ($event->club_id !== null && $user->hasClubRole($event->club_id, ['representative', 'treasurer'])));
    }

    public function review(User $user, ExpenseClaim $claim): bool
    {
        return $user->isAdmin() || ((int) $claim->user_id !== (int) $user->id && $claim->event?->club_id !== null
            && $user->hasClubRole($claim->event->club_id, ['expense_reviewer']));
    }

    public function reimburse(User $user, ExpenseClaim $claim): bool
    {
        return $user->isAdmin();
    }
}
