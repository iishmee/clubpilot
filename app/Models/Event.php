<?php

namespace App\Models;

use Database\Factories\EventFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Event extends Model
{
    /** @use HasFactory<EventFactory> */
    use HasFactory;

    public const STATUS_DRAFT = 'draft';

    public const STATUS_PENDING_REVIEW = 'pending_review';

    public const STATUS_REVISION_REQUESTED = 'revision_requested';

    public const STATUS_APPROVED = 'approved';

    public const STATUS_REJECTED = 'rejected';

    protected $fillable = [
        'organizer_id',
        'club_name',
        'title',
        'description',
        'objectives',
        'requirements',
        'starts_at',
        'ends_at',
        'proposal_status',
        'submitted_at',
        'review_feedback',
        'registration_capacity',
    ];

    protected function casts(): array
    {
        return [
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
            'submitted_at' => 'datetime',
        ];
    }

    public function organizer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'organizer_id');
    }

    public function reviews(): HasMany
    {
        return $this->hasMany(EventReview::class)->latest('reviewed_at');
    }

    public function reservations(): HasMany
    {
        return $this->hasMany(Reservation::class);
    }

    public function agendaSessions(): HasMany
    {
        return $this->hasMany(AgendaSession::class)->orderBy('starts_at');
    }

    public function registrations(): HasMany
    {
        return $this->hasMany(Registration::class);
    }

    public function attendances(): HasMany
    {
        
        return $this->hasMany(Attendance::class);
    }
    public function budget(): \Illuminate\Database\Eloquent\Relations\HasOne
    {
        return $this->hasOne(Budget::class);
    }

    public function feedbacks(): HasMany
    {
        return $this->hasMany(Feedback::class);
    }
    public function isApproved(): bool
    {
        return $this->proposal_status === self::STATUS_APPROVED;
    }

    /**
     * Seats available to attendees. Falls back to the capacity of the confirmed
     * venue so an organizer who never set a number cannot oversell the room.
     */
    public function seatLimit(): ?int
    {
        if ($this->registration_capacity !== null) {
            return (int) $this->registration_capacity;
        }

        $venueCapacity = Venue::query()
            ->whereIn('id', Reservation::query()
                ->select('venue_id')
                ->where('event_id', $this->id)
                ->where('status', Reservation::STATUS_APPROVED)
                ->whereNotNull('venue_id'))
            ->whereNotNull('capacity')
            ->min('capacity');

        return $venueCapacity === null ? null : (int) $venueCapacity;
    }
}
