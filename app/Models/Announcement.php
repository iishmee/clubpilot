<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Announcement extends Model
{
    /** @use HasFactory<\Database\Factories\AnnouncementFactory> */
    use HasFactory;
    public const AUDIENCE_ALL = 'all';

    public const AUDIENCE_ORGANIZERS = 'organizers';

    public const AUDIENCE_MEMBERS = 'members';

    protected $fillable = ['author_id', 'club_name', 'title', 'body', 'audience'];

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'author_id');
    }

    /** Admins see everything; others see their audience plus their own posts. */
    public function scopeVisibleTo(Builder $query, User $user): Builder
    {
        if ($user->isAdmin()) {
            return $query;
        }

        $own = $user->isOrganizer() ? self::AUDIENCE_ORGANIZERS : self::AUDIENCE_MEMBERS;

        return $query->where(fn (Builder $q) => $q
            ->whereIn('audience', [self::AUDIENCE_ALL, $own])
            ->orWhere('author_id', $user->id));
    }
}
