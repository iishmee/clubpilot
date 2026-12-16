<?php

namespace App\Policies;

use App\Models\User;
use App\Models\Announcement;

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
        return $user->isAdmin() || $user->isOrganizer();
    }

    public function delete(User $user, Announcement $announcement): bool
    {
        return $user->isAdmin() || $announcement->author_id === $user->id;
    }
}
