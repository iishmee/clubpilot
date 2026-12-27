<?php

namespace App\Services;

use App\Models\Announcement;
use App\Models\Notification;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class NotificationService
{
    public function notifyAnnouncement(Announcement $announcement): int
    {
        return DB::transaction(function () use ($announcement): int {
            $locked = Announcement::query()->lockForUpdate()->findOrFail($announcement->id);
            if ($locked->publish_at?->isFuture() || $locked->published_at !== null) {
                return 0;
            }
            $locked->update(['published_at' => now()]);
            $delivered = 0;
            User::query()->whereKeyNot($locked->author_id)->chunkById(200, function ($users) use ($locked, &$delivered): void {
                foreach ($users as $user) {
                    if ($user->isAdmin() && $locked->audience !== 'all') {
                        continue;
                    }
                    if (Announcement::query()->visibleTo($user)->whereKey($locked->id)->exists()) {
                        $notification = Notification::query()->firstOrCreate(['announcement_id' => $locked->id, 'user_id' => $user->id],
                            ['message' => 'New announcement: '.$locked->title]);
                        $delivered += (int) $notification->wasRecentlyCreated;
                    }
                }
            });

            return $delivered;
        });
    }
}
