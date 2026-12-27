<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Election extends Model
{
    use HasFactory;

    public const STATUS_DRAFT = 'draft';

    public const STATUS_ACTIVE = 'active';

    public const STATUS_COMPLETED = 'completed';

    public const STATUS_CANCELLED = 'cancelled';

    protected $fillable = [
        'club_id',
        'created_by',
        'title',
        'description',
        'nomination_start_date',
        'nomination_end_date',
        'start_date',
        'end_date',
        'status',
        'results_published',
        'published_at',
        'published_by',
    ];

    protected $casts = [
        'nomination_start_date' => 'datetime',
        'nomination_end_date' => 'datetime',
        'start_date' => 'datetime',
        'end_date' => 'datetime',
        'results_published' => 'boolean',
        'published_at' => 'datetime',
    ];

    public function club(): BelongsTo
    {
        return $this->belongsTo(Club::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function publisher(): BelongsTo
    {
        return $this->belongsTo(User::class, 'published_by');
    }

    public function positions(): HasMany
    {
        return $this->hasMany(ElectionPosition::class)
            ->orderBy('display_order');
    }

    public function candidates(): HasMany
    {
        return $this->hasMany(Candidate::class);
    }

    public function ballots(): HasMany
    {
        return $this->hasMany(Ballot::class);
    }

    public function isNominationOpen(): bool
    {
        return $this->status === self::STATUS_ACTIVE
            && $this->nomination_start_date !== null
            && $this->nomination_end_date !== null
            && now()->gte($this->nomination_start_date)
            && now()->lt($this->nomination_end_date)
            && ! $this->results_published;
    }

    public function isVotingOpen(): bool
    {
        return $this->status === self::STATUS_ACTIVE
            && now()->gte($this->start_date)
            && now()->lt($this->end_date)
            && ! $this->results_published;
    }

    public function hasEnded(): bool
    {
        return now()->gte($this->end_date);
    }

    public function canPublishResults(): bool
    {
        return $this->status === self::STATUS_ACTIVE
            && $this->hasEnded()
            && ! $this->results_published;
    }

    public function currentPhase(): string
    {
        if ($this->status === self::STATUS_CANCELLED) {
            return 'Cancelled';
        }

        if ($this->results_published) {
            return 'Results Published';
        }

        if ($this->status === self::STATUS_DRAFT) {
            return 'Draft';
        }

        if ($this->isNominationOpen()) {
            return 'Candidate Registration Open';
        }

        if ($this->isVotingOpen()) {
            return 'Voting Open';
        }

        if ($this->hasEnded()) {
            return 'Awaiting Results';
        }

        if (
            $this->nomination_start_date &&
            now()->lt($this->nomination_start_date)
        ) {
            return 'Upcoming';
        }

        return 'Awaiting Voting';
    }
}
