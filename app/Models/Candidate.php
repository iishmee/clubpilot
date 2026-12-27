<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Candidate extends Model
{
    use HasFactory;

    public const STATUS_APPROVED = 'approved';

    public const STATUS_REJECTED = 'rejected';

    public const STATUS_WITHDRAWN = 'withdrawn';

    protected $fillable = [
        'election_id',
        'election_position_id',
        'user_id',
        'current_position',
        'manifesto',
        'status',
        'total_votes',
        'is_winner',
        'registered_at',
    ];

    protected $casts = [
        'total_votes' => 'integer',
        'is_winner' => 'boolean',
        'registered_at' => 'datetime',
    ];

    public function election(): BelongsTo
    {
        return $this->belongsTo(Election::class);
    }

    public function position(): BelongsTo
    {
        return $this->belongsTo(
            ElectionPosition::class,
            'election_position_id'
        );
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function ballots(): HasMany
    {
        return $this->hasMany(Ballot::class);
    }

    public function isApproved(): bool
    {
        return $this->status === self::STATUS_APPROVED;
    }

    public function isWinner(): bool
    {
        return $this->is_winner;
    }

    public function voteCount(): int
    {
        return $this->ballots()->count();
    }
}
