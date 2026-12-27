<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ElectionRunoff extends Model
{
    protected $fillable = [
        'election_position_id',
        'created_by',
        'round',
        'seats',
        'starts_at',
        'ends_at',
    ];

    protected $casts = [
        'round' => 'integer',
        'seats' => 'integer',
        'starts_at' => 'datetime',
        'ends_at' => 'datetime',
    ];

    public function position(): BelongsTo
    {
        return $this->belongsTo(
            ElectionPosition::class,
            'election_position_id'
        );
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(
            User::class,
            'created_by'
        );
    }

    public function candidates(): BelongsToMany
    {
        return $this->belongsToMany(
            Candidate::class,
            'election_runoff_candidates',
            'runoff_id',
            'candidate_id'
        )->withTimestamps();
    }

    public function ballots(): HasMany
    {
        return $this->hasMany(
            ElectionRunoffBallot::class,
            'runoff_id'
        );
    }

    public function isVotingOpen(): bool
    {
        $election = $this->position?->election;

        return $election !== null
            && $election->status === Election::STATUS_ACTIVE
            && ! $election->results_published
            && $election->hasEnded()
            && now()->gte($this->starts_at)
            && now()->lt($this->ends_at);
    }

    public function hasEnded(): bool
    {
        return now()->gte($this->ends_at);
    }

    public function currentPhase(): string
    {
        $election = $this->position?->election;

        if ($election?->status === Election::STATUS_CANCELLED) {
            return 'Cancelled';
        }

        if ($election?->results_published) {
            return 'Results Published';
        }

        if ($this->isVotingOpen()) {
            return 'Voting Open';
        }

        if ($this->hasEnded()) {
            return 'Voting Closed';
        }

        return 'Upcoming';
    }
}
