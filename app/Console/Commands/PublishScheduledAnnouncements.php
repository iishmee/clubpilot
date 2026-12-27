<?php

namespace App\Console\Commands;

use App\Models\Announcement;
use App\Services\NotificationService;
use Illuminate\Console\Command;

class PublishScheduledAnnouncements extends Command
{
    protected $signature = 'clubpilot:publish-announcements';

    protected $description = 'Publish due announcements and deliver in-app notifications once';

    public function handle(NotificationService $notifications): int
    {
        $delivered = 0;
        Announcement::query()->whereNull('published_at')->whereNotNull('publish_at')->where('publish_at', '<=', now())
            ->eachById(function (Announcement $announcement) use ($notifications, &$delivered): void {
                $delivered += $notifications->notifyAnnouncement($announcement);
            });
        $this->info('Delivered '.$delivered.' notification(s).');

        return self::SUCCESS;
    }
}
