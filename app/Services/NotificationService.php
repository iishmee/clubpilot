<?php

namespace App\Services;
use App\Models\Announcement;
use App\Models\Notification;
use App\Models\User;

class NotificationService
{
    /**
     * Create a new class instance.
     */
    public function __construct()
    {
        //
    }
        /** Create one in-app notification per recipient; the author is never notified. */
    public function notifyAnnouncement(Announcement $announcement): int
    {
        $recipientIds = User::query()
            ->whereKeyNot($announcement->author_id)
            ->when($announcement->audience === Announcement::AUDIENCE_ORGANIZERS, fn ($q) => $q->where('role', 'organizer'))
            ->when($announcement->audience === Announcement::AUDIENCE_MEMBERS, fn ($q) => $q->where('role', 'member'))
            ->pluck('id');

        $now = now();
        $rows = $recipientIds->map(fn ($id) => [
            'user_id' => $id,
            'announcement_id' => $announcement->id,
            'message' => 'New announcement: '.$announcement->title,
            'created_at' => $now,
            'updated_at' => $now,
        ])->all();

        foreach (array_chunk($rows, 500) as $chunk) {
            Notification::query()->insert($chunk);
        }

        return count($rows);
    }
}
