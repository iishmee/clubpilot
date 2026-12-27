<?php

namespace App\Policies;

use App\Models\Announcement;
use App\Models\User;

class AnnouncementPolicy
{
    /**
     * Create a new policy instance.
     */
    public function __construct()
    {
        //
    }

    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, Announcement $announcement): bool
    {
        return Announcement::query()->visibleTo($user)->whereKey($announcement->getKey())->exists();
    }

    public function create(User $user): bool
    {
        return $user->isAdmin() || $user->isOrganizer() || $user->managedClubIds() !== [];
    }

    public function delete(User $user, Announcement $announcement): bool
    {
        return $user->isAdmin() || $announcement->author_id === $user->id;
    }
}
