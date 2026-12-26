<?php

namespace App\Models;

use Database\Factories\SpeakerFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Speaker extends Model
{
    /** @use HasFactory<SpeakerFactory> */
    use HasFactory;

    protected $fillable = ['name', 'email', 'organization', 'bio'];

    public function agendaSessions(): HasMany
    {
        return $this->hasMany(AgendaSession::class);
    }
}
