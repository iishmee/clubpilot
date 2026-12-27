<?php

namespace App\Models;

use Database\Factories\AnnouncementFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Announcement extends Model
{
    /** @use HasFactory<AnnouncementFactory> */
    use HasFactory;

    public const AUDIENCE_ALL = 'all';

    public const AUDIENCE_ORGANIZERS = 'organizers';

    public const AUDIENCE_MEMBERS = 'members';

    protected $fillable = ['author_id', 'club_name', 'title', 'body', 'audience', 'club_id', 'event_id', 'publish_at', 'published_at'];

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'author_id');
    }

    protected function casts(): array
    {
        return ['publish_at' => 'datetime', 'published_at' => 'datetime'];
    }

    public function scopeVisibleTo(Builder $query, User $user): Builder
    {
        if ($user->isAdmin()) {
            return $query;
        }

        return $query->where(function (Builder $q) use ($user): void {
            $q->where('author_id', $user->id)->orWhere(function (Builder $q) use ($user): void {
                $q->where(fn ($q) => $q->whereNull('publish_at')->orWhereNotNull('published_at'));
                $q->where(fn ($q) => $q->whereNull('club_id')->orWhereIn('club_id', Membership::query()
                    ->select('club_id')->where('user_id', $user->id)->where('status', Membership::STATUS_ACTIVE))
                    ->orWhereIn('club_id', $user->managedClubIds()));
                $q->where(function ($q) use ($user): void {
                    $q->where('audience', 'all')
                        ->when($user->isOrganizer(), fn ($q) => $q->orWhere('audience', 'organizers'))
                        ->when($user->isMember(), fn ($q) => $q->orWhere('audience', 'members'));
                    if ($user->managedClubIds() !== []) {
                        $q->orWhere(fn ($q) => $q->where('audience', 'officers')->whereIn('club_id', $user->managedClubIds()));
                    }
                    $q->orWhere(fn ($q) => $q->where('audience', 'volunteers')->whereIn('event_id', VolunteerOpportunity::query()
                        ->select('event_id')->whereIn('id', VolunteerApplication::query()->select('volunteer_opportunity_id')
                        ->where('user_id', $user->id)->where('status', VolunteerApplication::STATUS_ACCEPTED))));
                });
            });
        });
    }
}
