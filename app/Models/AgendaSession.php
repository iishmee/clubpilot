<?php

namespace App\Models;

use Database\Factories\AgendaSessionFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AgendaSession extends Model
{
    /** @use HasFactory<AgendaSessionFactory> */
    use HasFactory;

    protected $fillable = [
        'event_id',
        'speaker_id',
        'title',
        'description',
        'room',
        'starts_at',
        'ends_at',
    ];

    protected function casts(): array
    {
        return [
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
        ];
    }

    public function event(): BelongsTo
    {
        return $this->belongsTo(Event::class);
    }

    public function speaker(): BelongsTo
    {
        return $this->belongsTo(Speaker::class);
    }
}
