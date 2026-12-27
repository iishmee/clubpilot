<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class DuesCharge extends Model
{
    use HasFactory;

    protected $table = 'dues_charges';

    public const TYPES = [
        'membership' => 'Membership Fee',
        'monthly' => 'Monthly Fee',
        'semester' => 'Semester Fee',
        'annual' => 'Annual Fee',
        'event' => 'Event Fee',
        'other' => 'Other Fee',
    ];

    protected $fillable = [
        'club_id',
        'created_by',
        'title',
        'description',
        'type',
        'amount',
        'due_date',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
        'due_date' => 'date',
    ];

    public function club(): BelongsTo
    {
        return $this->belongsTo(Club::class);
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(
            User::class,
            'created_by'
        );
    }

    public function memberDues(): HasMany
    {
        return $this->hasMany(
            MemberDues::class,
            'dues_charge_id'
        );
    }

    public function typeLabel(): string
    {
        return self::TYPES[$this->type] ?? ucfirst($this->type);
    }
}
