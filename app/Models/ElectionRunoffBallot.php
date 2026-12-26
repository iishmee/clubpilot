<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ElectionRunoffBallot extends Model
{
    protected $fillable = [
        'runoff_id',
        'candidate_id',
        'voter_id',
        'voted_at',
    ];

    protected $casts = [
        'voted_at' => 'datetime',
    ];

    public function runoff(): BelongsTo
    {
        return $this->belongsTo(
            ElectionRunoff::class,
            'runoff_id'
        );
    }

    public function candidate(): BelongsTo
    {
        return $this->belongsTo(
            Candidate::class,
            'candidate_id'
        );
    }

    public function voter(): BelongsTo
    {
        return $this->belongsTo(
            User::class,
            'voter_id'
        );
    }
}
